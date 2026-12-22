<?php

namespace Vital\Imobiliaria\Http;

use Illuminate\View\View;
use Vital\Imobiliaria\Http\Controllers\WhatsappController;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Interesse;
use Vital\Imobiliaria\Models\Proposta;
use Vital\Imobiliaria\Models\Visita;
use Vital\Imobiliaria\Services\Compatibilidade;
use Webkul\User\Models\User;

class PainelDoLead
{
    public function __construct(private Compatibilidade $compatibilidade) {}

    public function compose(View $view): void
    {
        $lead = $view->getData()['lead'];
        $interesse = Interesse::where('lead_id', $lead->id)->first();
        $ids = bouncer()->getAuthorizedUserIds();

        $view->with([
            'interesse' => $interesse,
            'compativeis' => $interesse ? $this->compatibilidade->buscar($interesse) : collect(),
            'visitas' => Visita::with(['imovel', 'corretor'])->where('lead_id', $lead->id)->latest('inicio')->get(),
            'propostas' => Proposta::with('imovel')->where('lead_id', $lead->id)->latest('id')->get(),
            'disponiveis' => Imovel::where('situacao', 'disponivel')->when($interesse, fn ($q) => $q->where('finalidade', $interesse->finalidade))->orderBy('codigo')->get(['id', 'codigo', 'tipo', 'bairro', 'cidade']),
            'mensagens' => bouncer()->hasPermission('whatsapp') ? WhatsappController::mensagens($lead->person_id) : collect(),
            'cidades' => Imovel::distinct()->orderBy('cidade')->pluck('cidade'),
            'corretores' => User::where('status', 1)->when($ids, fn ($q) => $q->whereIn('id', $ids))->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
