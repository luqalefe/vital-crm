<?php

namespace Vital\Imobiliaria\DataGrids;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Vital\Imobiliaria\Models\Imovel;
use Webkul\DataGrid\DataGrid;

class ImovelDataGrid extends DataGrid
{
    public function prepareQueryBuilder(): Builder
    {
        return DB::table('imoveis')->select('id', 'codigo', 'titulo', 'finalidade', 'tipo', 'situacao', 'valor', 'cidade', 'bairro', 'quartos');
    }

    public function prepareColumns(): void
    {
        $this->addColumn(['index' => 'codigo', 'label' => 'Código', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'titulo', 'label' => 'Título', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'finalidade', 'label' => 'Finalidade', 'type' => 'string', 'sortable' => true, 'searchable' => false, 'filterable' => true, 'closure' => fn ($r) => Imovel::FINALIDADES[$r->finalidade] ?? $r->finalidade]);
        $this->addColumn(['index' => 'tipo', 'label' => 'Tipo', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'bairro', 'label' => 'Bairro', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'cidade', 'label' => 'Cidade', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filterable' => true]);
        $this->addColumn(['index' => 'quartos', 'label' => 'Quartos', 'type' => 'integer', 'sortable' => true, 'searchable' => false, 'filterable' => true]);
        $this->addColumn(['index' => 'valor', 'label' => 'Valor', 'type' => 'integer', 'sortable' => true, 'searchable' => false, 'filterable' => true, 'closure' => fn ($r) => $r->valor === null ? 'Sob consulta' : core()->formatBasePrice($r->valor)]);
        $this->addColumn(['index' => 'situacao', 'label' => 'Situação', 'type' => 'string', 'sortable' => true, 'searchable' => false, 'filterable' => true, 'closure' => fn ($r) => Imovel::SITUACOES[$r->situacao] ?? $r->situacao]);
    }

    public function prepareActions(): void
    {
        foreach (['view' => ['icon-eye', 'Ver', 'GET'], 'edit' => ['icon-edit', 'Editar', 'GET'], 'delete' => ['icon-delete', 'Excluir', 'DELETE']] as $acao => [$icone, $titulo, $metodo]) {
            if (bouncer()->hasPermission("imoveis.$acao")) {
                $this->addAction(['index' => $acao, 'icon' => $icone, 'title' => $titulo, 'method' => $metodo, 'url' => fn ($r) => route("admin.imobiliaria.imoveis.$acao", $r->id)]);
            }
        }
    }
}
