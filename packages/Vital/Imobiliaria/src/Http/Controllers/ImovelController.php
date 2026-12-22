<?php

namespace Vital\Imobiliaria\Http\Controllers;

use Vital\Imobiliaria\DataGrids\ImovelDataGrid;
use Vital\Imobiliaria\Http\Requests\ImovelRequest;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Repositories\ImovelRepository;
use Webkul\Contact\Models\Person;
use Webkul\User\Models\User;

class ImovelController extends Controller
{
    public function __construct(private ImovelRepository $imoveis) {}

    public function index()
    {
        return request()->ajax() ? datagrid(ImovelDataGrid::class)->process() : view('imobiliaria::imoveis.index');
    }

    public function create()
    {
        return $this->formulario(new Imovel(['finalidade' => 'venda', 'situacao' => 'disponivel', 'publicado' => true]));
    }

    public function store(ImovelRequest $request)
    {
        $imovel = $this->imoveis->create($request->permitidos());
        session()->flash('success', 'Imóvel cadastrado.');

        return redirect()->route(bouncer()->hasPermission('imoveis.view') ? 'admin.imobiliaria.imoveis.view' : 'admin.imobiliaria.imoveis.index', $imovel->id);
    }

    public function view(int $id)
    {
        return view('imobiliaria::imoveis.view', ['imovel' => $this->imoveis->findOrFail($id), 'sigilo' => bouncer()->hasPermission('imoveis.proprietario')]);
    }

    public function edit(int $id)
    {
        return $this->formulario($this->imoveis->findOrFail($id));
    }

    public function update(ImovelRequest $request, int $id)
    {
        $this->imoveis->findOrFail($id)->update($request->permitidos());
        session()->flash('success', 'Imóvel atualizado.');

        return redirect()->route(bouncer()->hasPermission('imoveis.view') ? 'admin.imobiliaria.imoveis.view' : 'admin.imobiliaria.imoveis.index', $id);
    }

    public function destroy(int $id)
    {
        $imovel = $this->imoveis->findOrFail($id);
        if ($imovel->propostas()->exists() || $imovel->visitas()->exists()) {
            return response()->json(['message' => 'Este imóvel tem visitas ou propostas. Marque como inativo em vez de excluir.'], 422);
        }
        $imovel->delete();

        return response()->json(['message' => 'Imóvel excluído.']);
    }

    private function formulario(Imovel $imovel)
    {
        $sigilo = bouncer()->hasPermission('imoveis.proprietario');

        return view('imobiliaria::imoveis.form', [
            'imovel' => $imovel, 'sigilo' => $sigilo, 'corretores' => User::where('status', 1)->orderBy('name')->get(['id', 'name']),
            'pessoas' => $sigilo ? bouncer()->scopeToAuthorizedUsers(Person::query())->orWhere('id', $imovel->proprietario_id)->orderBy('name')->get(['id', 'name', 'organization_id']) : collect(),
        ]);
    }
}
