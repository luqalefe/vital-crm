<?php

namespace Vital\Imobiliaria\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Proposta;
use Webkul\Lead\Models\Lead;

class Negociacao
{
    public function __construct(private Funil $funil) {}

    public function propor(Lead $lead, array $d, ?int $userId): Proposta
    {
        return DB::transaction(function () use ($lead, $d, $userId) {
            $imovel = Imovel::whereKey($d['imovel_id'])->lockForUpdate()->firstOrFail();
            if (! $imovel->disponivel()) {
                throw ValidationException::withMessages(['imovel_id' => 'Este imóvel não está disponível para proposta.']);
            }
            $proposta = Proposta::create([
                'lead_id' => $lead->id, 'imovel_id' => $imovel->id, 'user_id' => $userId,
                'valor' => $d['valor'], 'condicoes' => $d['condicoes'] ?? null, 'situacao' => 'enviada',
            ]);
            $this->funil->avancar($lead, 'proposta');

            return $proposta;
        });
    }

    public function aceitar(Proposta $proposta): void
    {
        DB::transaction(function () use ($proposta) {
            // O imóvel é sempre travado primeiro: só um aceite por vez.
            $imovel = Imovel::whereKey($proposta->imovel_id)->lockForUpdate()->firstOrFail();
            $p = $this->aberta($proposta);
            if (! $imovel->disponivel()) {
                throw ValidationException::withMessages(['proposta' => 'O imóvel não está mais disponível.']);
            }

            $p->update([
                'situacao' => 'aceita', 'respondida_em' => now(),
                'comissao_valor' => $imovel->comissao === null ? null : round($p->valor * $imovel->comissao / 100, 2),
            ]);
            Proposta::where('imovel_id', $imovel->id)->where('situacao', 'enviada')->update(['situacao' => 'recusada', 'respondida_em' => now()]);
            $imovel->update(['situacao' => 'reservado']);
            $p->lead->update(['lead_value' => $p->valor]);
            $this->funil->avancar($p->lead, 'documentacao');
        });
    }

    public function recusar(Proposta $proposta): void
    {
        DB::transaction(fn () => $this->aberta($proposta)->update(['situacao' => 'recusada', 'respondida_em' => now()]));
    }

    public function leadGanho(Lead $lead): void
    {
        $this->comReserva($lead, fn (Imovel $i) => $i->update(['situacao' => $i->finalidade === 'aluguel' ? 'alugado' : 'vendido']));
    }

    public function leadEncerrado(Lead $lead): void
    {
        DB::transaction(function () use ($lead) {
            $this->comReserva($lead, fn (Imovel $i) => $i->update(['situacao' => 'disponivel']));
            Proposta::where('lead_id', $lead->id)->whereIn('situacao', ['enviada', 'aceita'])->update(['situacao' => 'cancelada']);
        });
    }

    /** Executa a ação nos imóveis que ESTE lead reservou. */
    private function comReserva(Lead $lead, callable $acao): void
    {
        DB::transaction(fn () => Imovel::where('situacao', 'reservado')
            ->whereIn('id', Proposta::where('lead_id', $lead->id)->where('situacao', 'aceita')->select('imovel_id'))
            ->lockForUpdate()->get()->each($acao));
    }

    private function aberta(Proposta $proposta): Proposta
    {
        $p = Proposta::whereKey($proposta->id)->lockForUpdate()->firstOrFail();
        if ($p->situacao !== 'enviada') {
            throw ValidationException::withMessages(['proposta' => 'Esta proposta já foi respondida.']);
        }

        return $p;
    }
}
