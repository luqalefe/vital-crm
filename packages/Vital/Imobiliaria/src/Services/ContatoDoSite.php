<?php

namespace Vital\Imobiliaria\Services;

use Illuminate\Support\Facades\DB;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Interesse;
use Webkul\Activity\Models\Activity;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;

/** Transforma um contato do site em pessoa e lead, sem duplicar. */
class ContatoDoSite
{
    public function __construct(private Cadastro $cadastro) {}

    public function receber(array $d): Lead
    {
        $imovel = empty($d['codigo']) ? null : Imovel::where('codigo', $d['codigo'])->where('publicado', true)->first();
        $mensagem = Cadastro::limpar(trim((string) ($d['mensagem'] ?? ''))) ?: 'Contato pelo site, sem mensagem.';

        return DB::transaction(function () use ($d, $imovel, $mensagem) {
            $pessoa = $this->cadastro->pessoa($d['nome'], $d['telefone'], $d['email'] ?? null, $imovel?->user_id);

            if ($lead = $this->leadAberto($pessoa, $imovel)) {
                $nota = Activity::create(['type' => 'note', 'title' => 'Novo contato pelo site', 'comment' => $mensagem, 'is_done' => 1, 'user_id' => $lead->user_id]);
                $nota->leads()->attach($lead->id);

                return $lead;
            }

            return $this->cadastro->abrirLead($pessoa, $d['nome'], $mensagem, $imovel, $d['finalidade'] ?? null, 'Site');
        });
    }

    private function leadAberto(Person $pessoa, ?Imovel $imovel): ?Lead
    {
        return Lead::where('person_id', $pessoa->id)
            ->whereHas('stage', fn ($q) => $q->whereNotIn('code', ['won', 'lost']))
            ->whereIn('id', Interesse::where('imovel_id', $imovel?->id)->select('lead_id'))
            ->latest('id')->first();
    }
}
