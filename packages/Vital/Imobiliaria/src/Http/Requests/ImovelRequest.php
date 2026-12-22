<?php

namespace Vital\Imobiliaria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Vital\Imobiliaria\Models\Imovel;

class ImovelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->fotos)) {
            $this->merge(['fotos' => array_values(array_filter(array_map('trim', preg_split('/\R/', $this->fotos))))]);
        }
        foreach (['quartos', 'suites', 'banheiros', 'vagas'] as $c) {
            $this->merge([$c => $this->input($c) ?? 0]);
        }
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:30', Rule::unique('imoveis', 'codigo')->ignore($this->route('id'))],
            'finalidade' => ['required', Rule::in(array_keys(Imovel::FINALIDADES))],
            'tipo' => 'required|string|max:40', 'titulo' => 'required|string|max:255', 'descricao' => 'nullable|string|max:10000',
            'situacao' => ['required', Rule::in(array_keys(Imovel::SITUACOES))],
            'valor' => 'nullable|numeric|min:0|max:9999999999', 'condominio' => 'nullable|numeric|min:0|max:99999999', 'iptu' => 'nullable|numeric|min:0|max:99999999',
            'cidade' => 'required|string|max:80', 'bairro' => 'nullable|string|max:80', 'endereco' => 'nullable|string|max:255', 'cep' => 'nullable|string|max:9',
            'quartos' => 'integer|min:0|max:999', 'suites' => 'integer|min:0|max:999', 'banheiros' => 'integer|min:0|max:999', 'vagas' => 'integer|min:0|max:9999',
            'area' => 'nullable|numeric|min:0|max:9999999999', 'destaque' => 'sometimes|boolean', 'publicado' => 'sometimes|boolean',
            'fotos' => 'nullable|array|max:60', 'fotos.*' => 'url:https|max:500',
            'proprietario_id' => 'nullable|integer|exists:persons,id', 'user_id' => 'nullable|integer|exists:users,id',
            'exclusividade_ate' => 'nullable|date', 'comissao' => 'nullable|numeric|min:0|max:100',
        ];
    }

    /** Dados que este usuário pode gravar. */
    public function permitidos(): array
    {
        $d = $this->validated();

        return bouncer()->hasPermission('imoveis.proprietario') ? $d : array_diff_key($d, array_flip(Imovel::SIGILOSOS));
    }
}
