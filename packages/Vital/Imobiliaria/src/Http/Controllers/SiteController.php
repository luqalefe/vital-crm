<?php

namespace Vital\Imobiliaria\Http\Controllers;

use Illuminate\Http\Request;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Services\Cadastro;
use Vital\Imobiliaria\Services\ContatoDoSite;

/** API pública usada pelo site da imobiliária. */
class SiteController extends Controller
{
    private const CAMPOS = ['codigo', 'finalidade', 'tipo', 'titulo', 'valor', 'condominio', 'cidade', 'bairro', 'quartos', 'suites', 'banheiros', 'vagas', 'area', 'destaque', 'fotos'];

    public function imoveis()
    {
        return Imovel::where('situacao', 'disponivel')->where('publicado', true)->latest('id')->get(self::CAMPOS)
            ->map(fn (Imovel $i) => array_merge($i->only(self::CAMPOS), ['valor' => (float) $i->valor, 'condominio' => (float) $i->condominio, 'area' => (float) $i->area, 'fotos' => $i->fotos ?? []]));
    }

    public function contato(Request $request, ContatoDoSite $contatos)
    {
        $request->merge(['telefone' => Cadastro::telefone(is_string($request->telefone) ? $request->telefone : '')]);
        $d = $request->validate([
            'nome' => 'required|string|max:120', 'telefone' => 'required|digits_between:10,11', 'email' => 'nullable|email|max:150',
            'mensagem' => 'nullable|string|max:2000', 'codigo' => 'nullable|string|max:30', 'finalidade' => 'nullable|in:venda,aluguel',
        ]);
        // Campo invisível no site: só robô preenche.
        if (! $request->filled('empresa_site')) {
            $contatos->receber($d);
        }

        return response()->json(['mensagem' => 'Recebemos seu contato.'], 201);
    }
}
