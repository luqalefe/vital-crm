<?php

namespace Vital\Imobiliaria\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vital\Imobiliaria\Contracts\Captacao as CaptacaoContract;

/** Rascunho de imóvel ditado pelo WhatsApp: aberta, confirmada ou cancelada. */
class Captacao extends Model implements CaptacaoContract
{
    protected $table = 'captacoes';

    protected $fillable = ['user_id', 'imovel_id', 'situacao', 'dados', 'falas'];

    protected $casts = ['dados' => 'array'];

    public function imovel(): BelongsTo
    {
        return $this->belongsTo(ImovelProxy::modelClass());
    }
}
