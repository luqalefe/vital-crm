<?php

namespace Vital\Imobiliaria\Http\Controllers;

use Illuminate\Routing\Controller as BaseController;
use Vital\Imobiliaria\Models\Proposta;
use Vital\Imobiliaria\Models\Visita;
use Webkul\Lead\Models\Lead;

abstract class Controller extends BaseController
{
    /** Lead que o usuário pode ver. Fora do alcance dele, é como se não existisse. */
    protected function lead(int $id): Lead
    {
        return bouncer()->scopeToAuthorizedUsers(Lead::query())->findOrFail($id);
    }

    protected function conferir(Visita|Proposta $registro): Visita|Proposta
    {
        $ids = bouncer()->getAuthorizedUserIds();
        abort_if($ids !== null && ! in_array($registro->user_id, $ids) && ! in_array($registro->lead->user_id, $ids), 404);

        return $registro;
    }

    protected function voltar(string $mensagem)
    {
        session()->flash('success', $mensagem);

        return redirect()->back();
    }
}
