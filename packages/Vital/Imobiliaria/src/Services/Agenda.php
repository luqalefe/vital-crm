<?php

namespace Vital\Imobiliaria\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Visita;
use Webkul\Activity\Models\Activity;
use Webkul\Lead\Models\Lead;
use Webkul\User\Models\User;

class Agenda
{
    public function __construct(private Funil $funil) {}

    public function agendar(Lead $lead, array $d): Visita
    {
        $inicio = Carbon::parse($d['inicio']);
        $fim = $inicio->copy()->addMinutes((int) $d['duracao']);

        return DB::transaction(function () use ($lead, $d, $inicio, $fim) {
            // Trava o corretor e o imóvel: dois agendamentos simultâneos não passam juntos.
            $corretor = User::whereKey($d['user_id'])->lockForUpdate()->firstOrFail();
            $imovel = Imovel::whereKey($d['imovel_id'])->lockForUpdate()->firstOrFail();

            if (! $imovel->disponivel()) {
                throw ValidationException::withMessages(['imovel_id' => 'Este imóvel não está disponível para visita.']);
            }

            if (Visita::where('user_id', $corretor->id)->where('situacao', 'agendada')->where('inicio', '<', $fim)->where('fim', '>', $inicio)->exists()) {
                throw ValidationException::withMessages(['inicio' => "{$corretor->name} já tem visita nesse horário."]);
            }

            $atividade = Activity::create([
                'title' => "Visita ao imóvel {$imovel->codigo}", 'type' => 'meeting', 'location' => trim("{$imovel->bairro}, {$imovel->cidade}", ', '),
                'schedule_from' => $inicio, 'schedule_to' => $fim, 'is_done' => 0, 'user_id' => $corretor->id,
            ]);
            $atividade->leads()->attach($lead->id);
            $atividade->participants()->create(['user_id' => $corretor->id]);
            if ($lead->person_id) {
                $atividade->participants()->create(['person_id' => $lead->person_id]);
            }

            $visita = Visita::create([
                'lead_id' => $lead->id, 'imovel_id' => $imovel->id, 'user_id' => $corretor->id, 'activity_id' => $atividade->id,
                'inicio' => $inicio, 'fim' => $fim, 'situacao' => 'agendada',
            ]);
            $this->funil->avancar($lead, 'visita');

            return $visita;
        });
    }

    public function realizar(Visita $visita, array $d): void
    {
        $this->encerrar($visita, function (Visita $v) use ($d) {
            $v->update(['situacao' => 'realizada', 'nota' => $d['nota'] ?? null, 'retorno' => $d['retorno'] ?? null]);
            $v->activity?->update(['is_done' => 1, 'comment' => $d['retorno'] ?? null]);
        });
    }

    public function cancelar(Visita $visita): void
    {
        $this->encerrar($visita, function (Visita $v) {
            $atividade = $v->activity;
            $v->update(['situacao' => 'cancelada', 'activity_id' => null]);
            $atividade?->delete();
        });
    }

    private function encerrar(Visita $visita, callable $acao): void
    {
        DB::transaction(function () use ($visita, $acao) {
            $v = Visita::whereKey($visita->id)->lockForUpdate()->firstOrFail();
            if ($v->situacao !== 'agendada') {
                throw ValidationException::withMessages(['visita' => 'Esta visita já foi encerrada.']);
            }
            $acao($v);
        });
    }
}
