<?php

namespace Vital\Imobiliaria\DataGrids;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Vital\Imobiliaria\Models\Visita;
use Webkul\DataGrid\DataGrid;

class VisitaDataGrid extends DataGrid
{
    public function prepareQueryBuilder(): Builder
    {
        $q = DB::table('visitas')
            ->join('leads', 'leads.id', '=', 'visitas.lead_id')->join('imoveis', 'imoveis.id', '=', 'visitas.imovel_id')
            ->leftJoin('persons', 'persons.id', '=', 'leads.person_id')->leftJoin('users', 'users.id', '=', 'visitas.user_id')
            ->select('visitas.id', 'visitas.lead_id', 'imoveis.codigo', 'imoveis.titulo', 'persons.name as cliente', 'users.name as corretor', 'visitas.situacao', 'visitas.inicio', 'visitas.nota');

        if (($ids = bouncer()->getAuthorizedUserIds()) !== null) {
            $q->where(fn ($q) => $q->whereIn('visitas.user_id', $ids)->orWhereIn('leads.user_id', $ids));
        }
        foreach (['id' => 'visitas.id', 'cliente' => 'persons.name', 'corretor' => 'users.name', 'situacao' => 'visitas.situacao', 'codigo' => 'imoveis.codigo', 'titulo' => 'imoveis.titulo', 'inicio' => 'visitas.inicio'] as $indice => $coluna) {
            $this->addFilter($indice, $coluna);
        }

        return $q;
    }

    public function prepareColumns(): void
    {
        $this->addColumn(['index' => 'inicio', 'label' => 'Quando', 'type' => 'date', 'sortable' => true, 'searchable' => false, 'filterable' => true, 'closure' => fn ($r) => Carbon::parse($r->inicio)->format('d/m/Y H:i')]);
        $this->addColumn(['index' => 'codigo', 'label' => 'Imóvel', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'titulo', 'label' => 'Título', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'cliente', 'label' => 'Cliente', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'corretor', 'label' => 'Corretor', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'situacao', 'label' => 'Situação', 'type' => 'string', 'sortable' => true, 'searchable' => false, 'filterable' => true, 'closure' => fn ($r) => Visita::SITUACOES[$r->situacao] ?? $r->situacao]);
        $this->addColumn(['index' => 'nota', 'label' => 'Nota', 'type' => 'integer', 'sortable' => true, 'searchable' => false, 'filterable' => true]);
    }

    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('leads.view')) {
            $this->addAction(['index' => 'view', 'icon' => 'icon-eye', 'title' => 'Abrir atendimento', 'method' => 'GET', 'url' => fn ($r) => route('admin.leads.view', $r->lead_id)]);
        }
    }
}
