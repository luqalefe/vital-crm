<?php

namespace Vital\Imobiliaria\Http\Controllers;

use Illuminate\Http\Request;
use Vital\Imobiliaria\Models\Interesse;

class InteresseController extends Controller
{
    public function update(Request $request, int $leadId)
    {
        $lead = $this->lead($leadId);
        $d = $request->validate([
            'finalidade' => 'required|in:venda,aluguel', 'tipos' => 'nullable|array|max:20', 'tipos.*' => 'string|max:40', 'cidades' => 'nullable|array|max:50', 'cidades.*' => 'string|max:80',
            'bairros' => 'nullable|string|max:1000', 'quartos_min' => 'nullable|integer|min:1|max:50', 'valor_max' => 'nullable|numeric|min:1|max:9999999999',
        ]);
        $bairros = array_values(array_filter(array_map('trim', explode(',', $d['bairros'] ?? ''))));

        Interesse::updateOrCreate(['lead_id' => $lead->id], [
            'finalidade' => $d['finalidade'], 'tipos' => $d['tipos'] ?? null, 'cidades' => $d['cidades'] ?? null, 'bairros' => $bairros ?: null,
            'quartos_min' => $d['quartos_min'] ?? null, 'valor_max' => $d['valor_max'] ?? null,
        ]);

        return $this->voltar('Interesse salvo.');
    }
}
