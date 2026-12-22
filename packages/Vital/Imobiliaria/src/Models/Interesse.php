<?php

namespace Vital\Imobiliaria\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vital\Imobiliaria\Contracts\Interesse as InteresseContract;
use Webkul\Lead\Models\LeadProxy;

/** O que o cliente de um lead procura. */
class Interesse extends Model implements InteresseContract
{
    protected $table = 'interesses';

    protected $fillable = ['lead_id', 'imovel_id', 'finalidade', 'tipos', 'cidades', 'bairros', 'quartos_min', 'valor_max'];

    protected $casts = ['tipos' => 'array', 'cidades' => 'array', 'bairros' => 'array', 'quartos_min' => 'integer'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(LeadProxy::modelClass());
    }

    public function imovel(): BelongsTo
    {
        return $this->belongsTo(ImovelProxy::modelClass());
    }
}
