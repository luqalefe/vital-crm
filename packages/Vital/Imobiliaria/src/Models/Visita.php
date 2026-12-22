<?php

namespace Vital\Imobiliaria\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vital\Imobiliaria\Contracts\Visita as VisitaContract;
use Webkul\Activity\Models\ActivityProxy;
use Webkul\Lead\Models\LeadProxy;
use Webkul\User\Models\UserProxy;

class Visita extends Model implements VisitaContract
{
    public const SITUACOES = ['agendada' => 'Agendada', 'realizada' => 'Realizada', 'cancelada' => 'Cancelada'];

    protected $table = 'visitas';

    protected $fillable = ['lead_id', 'imovel_id', 'user_id', 'activity_id', 'inicio', 'fim', 'situacao', 'nota', 'retorno'];

    protected $casts = ['inicio' => 'datetime', 'fim' => 'datetime', 'nota' => 'integer'];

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

    public function activity(): BelongsTo
    {
        return $this->belongsTo(ActivityProxy::modelClass());
    }
}
