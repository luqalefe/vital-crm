<?php

namespace Vital\Imobiliaria\Http\Controllers;

use Illuminate\Http\Request;
use Vital\Imobiliaria\DataGrids\PropostaDataGrid;
use Vital\Imobiliaria\Models\Proposta;
use Vital\Imobiliaria\Services\Negociacao;

class PropostaController extends Controller
{
    public function __construct(private Negociacao $negociacao) {}

    public function index()
    {
        return request()->ajax() ? datagrid(PropostaDataGrid::class)->process() : view('imobiliaria::lista', ['titulo' => 'Propostas', 'rota' => 'admin.imobiliaria.propostas.index']);
    }

    public function store(Request $request, int $leadId)
    {
        $lead = $this->lead($leadId);
        $d = $request->validate(['imovel_id' => 'required|integer|exists:imoveis,id', 'valor' => 'required|numeric|min:1|max:99999999', 'condicoes' => 'nullable|string|max:2000']);
        $this->negociacao->propor($lead, $d, auth()->guard('user')->id());

        return $this->voltar('Proposta registrada.');
    }

    public function aceitar(int $id)
    {
        $this->negociacao->aceitar($this->conferir(Proposta::findOrFail($id)));

        return $this->voltar('Proposta aceita. O imóvel está reservado.');
    }

    public function recusar(int $id)
    {
        $this->negociacao->recusar($this->conferir(Proposta::findOrFail($id)));

        return $this->voltar('Proposta recusada.');
    }
}
