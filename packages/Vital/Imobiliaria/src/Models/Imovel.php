<?php

namespace Vital\Imobiliaria\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Vital\Imobiliaria\Contracts\Imovel as ImovelContract;
use Webkul\Contact\Models\PersonProxy;
use Webkul\User\Models\UserProxy;

class Imovel extends Model implements ImovelContract
{
    public const FINALIDADES = ['venda' => 'Venda', 'aluguel' => 'Aluguel'];

    public const SITUACOES = ['disponivel' => 'Disponível', 'reservado' => 'Reservado', 'vendido' => 'Vendido', 'alugado' => 'Alugado', 'inativo' => 'Inativo'];

    public const TIPOS = ['Casa', 'Apartamento', 'Kitnet', 'Lote', 'Lote em condomínio', 'Galpão', 'Loja', 'Sala', 'Salão', 'Prédio', 'Chácara', 'Sítio'];

    /** Só para quem tem a permissão imoveis.proprietario. */
    public const SIGILOSOS = ['endereco', 'cep', 'proprietario_id'];

    protected $table = 'imoveis';

    protected $fillable = [
        'codigo', 'finalidade', 'tipo', 'titulo', 'descricao', 'situacao', 'valor', 'condominio', 'iptu', 'cidade', 'bairro', 'endereco', 'cep',
        'quartos', 'suites', 'banheiros', 'vagas', 'area', 'destaque', 'publicado', 'fotos', 'proprietario_id', 'user_id', 'exclusividade_ate', 'comissao',
    ];

    protected $casts = [
        'fotos' => 'array', 'destaque' => 'boolean', 'publicado' => 'boolean', 'exclusividade_ate' => 'date',
        'quartos' => 'integer', 'suites' => 'integer', 'banheiros' => 'integer', 'vagas' => 'integer',
    ];

    public function proprietario(): BelongsTo
    {
        return $this->belongsTo(PersonProxy::modelClass(), 'proprietario_id');
    }

    public function corretor(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass(), 'user_id');
    }

    public function propostas(): HasMany
    {
        return $this->hasMany(PropostaProxy::modelClass());
    }

    public function visitas(): HasMany
    {
        return $this->hasMany(VisitaProxy::modelClass());
    }

    public function disponivel(): bool
    {
        return $this->situacao === 'disponivel';
    }

    public function precoFormatado(): string
    {
        return $this->valor === null ? 'Sob consulta' : core()->formatBasePrice($this->valor).($this->finalidade === 'aluguel' ? ' por mês' : '');
    }
}
