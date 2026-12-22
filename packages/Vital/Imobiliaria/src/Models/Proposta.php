<?php

namespace Vital\Imobiliaria\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vital\Imobiliaria\Contracts\Proposta as PropostaContract;
use Webkul\Lead\Models\LeadProxy;
use Webkul\User\Models\UserProxy;

class Proposta extends Model implements PropostaContract
{
    public const SITUACOES = ['enviada' => 'Enviada', 'aceita' => 'Aceita', 'recusada' => 'Recusada', 'cancelada' => 'Cancelada'];

    protected $table = 'propostas';

    protected $fillable = ['lead_id', 'imovel_id', 'user_id', 'valor', 'condicoes', 'situacao', 'comissao_valor', 'respondida_em'];

    protected $casts = ['respondida_em' => 'datetime'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(LeadProxy::modelClass());
    }

    public function imovel(): BelongsTo
    {
        return $this->belongsTo(ImovelProxy::modelClass());
    }

    public function corretor(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass(), 'user_id');
    }
}
