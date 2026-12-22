<?php

namespace Vital\Imobiliaria\DataGrids;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Vital\Imobiliaria\Models\Proposta;
use Webkul\DataGrid\DataGrid;

class PropostaDataGrid extends DataGrid
{
    public function prepareQueryBuilder(): Builder
    {
        $q = DB::table('propostas')
            ->join('leads', 'leads.id', '=', 'propostas.lead_id')->join('imoveis', 'imoveis.id', '=', 'propostas.imovel_id')
            ->leftJoin('persons', 'persons.id', '=', 'leads.person_id')->leftJoin('users', 'users.id', '=', 'propostas.user_id')
            ->select('propostas.id', 'propostas.lead_id', 'imoveis.codigo', 'imoveis.titulo', 'persons.name as cliente', 'users.name as corretor', 'propostas.situacao', 'propostas.valor', 'propostas.comissao_valor');

        if (($ids = bouncer()->getAuthorizedUserIds()) !== null) {
            $q->where(fn ($q) => $q->whereIn('propostas.user_id', $ids)->orWhereIn('leads.user_id', $ids));
        }
        foreach (['id' => 'propostas.id', 'cliente' => 'persons.name', 'corretor' => 'users.name', 'situacao' => 'propostas.situacao', 'codigo' => 'imoveis.codigo', 'titulo' => 'imoveis.titulo', 'valor' => 'propostas.valor'] as $indice => $coluna) {
            $this->addFilter($indice, $coluna);
        }

        return $q;
    }

    public function prepareColumns(): void
    {
        $this->addColumn(['index' => 'codigo', 'label' => 'Imóvel', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'titulo', 'label' => 'Título', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'cliente', 'label' => 'Cliente', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'corretor', 'label' => 'Corretor', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'valor', 'label' => 'Proposta', 'type' => 'integer', 'sortable' => true, 'searchable' => false, 'filterable' => true, 'closure' => fn ($r) => core()->formatBasePrice($r->valor)]);
        $this->addColumn(['index' => 'comissao_valor', 'label' => 'Comissão', 'type' => 'integer', 'sortable' => true, 'searchable' => false, 'filterable' => true, 'closure' => fn ($r) => $r->comissao_valor === null ? '--' : core()->formatBasePrice($r->comissao_valor)]);
        $this->addColumn(['index' => 'situacao', 'label' => 'Situação', 'type' => 'string', 'sortable' => true, 'searchable' => false, 'filterable' => true, 'closure' => fn ($r) => Proposta::SITUACOES[$r->situacao] ?? $r->situacao]);
    }

    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('leads.view')) {
            $this->addAction(['index' => 'view', 'icon' => 'icon-eye', 'title' => 'Abrir atendimento', 'method' => 'GET', 'url' => fn ($r) => route('admin.leads.view', $r->lead_id)]);
        }
    }
}
