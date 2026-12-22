<?php

namespace Vital\Imobiliaria\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Vital\Imobiliaria\DataGrids\VisitaDataGrid;
use Vital\Imobiliaria\Models\Visita;
use Vital\Imobiliaria\Services\Agenda;

class VisitaController extends Controller
{
    public function __construct(private Agenda $agenda) {}

    public function index()
    {
        return request()->ajax() ? datagrid(VisitaDataGrid::class)->process() : view('imobiliaria::lista', ['titulo' => 'Visitas', 'rota' => 'admin.imobiliaria.visitas.index']);
    }

    public function store(Request $request, int $leadId)
    {
        $lead = $this->lead($leadId);
        $corretor = Rule::exists('users', 'id')->where('status', 1);
        if ($ids = bouncer()->getAuthorizedUserIds()) {
            $corretor->whereIn('id', $ids);
        }
        $this->agenda->agendar($lead, $request->validate([
            'imovel_id' => 'required|integer|exists:imoveis,id', 'user_id' => ['required', 'integer', $corretor],
            'inicio' => 'required|date|after:now', 'duracao' => 'required|integer|min:15|max:240',
        ]));

        return $this->voltar('Visita agendada.');
    }

    public function realizar(Request $request, int $id)
    {
        $visita = $this->conferir(Visita::findOrFail($id));
        $this->agenda->realizar($visita, $request->validate(['nota' => 'nullable|integer|between:1,5', 'retorno' => 'nullable|string|max:2000']));

        return $this->voltar('Retorno da visita registrado.');
    }

    public function cancelar(int $id)
    {
        $this->agenda->cancelar($this->conferir(Visita::findOrFail($id)));

        return $this->voltar('Visita cancelada.');
    }
}
