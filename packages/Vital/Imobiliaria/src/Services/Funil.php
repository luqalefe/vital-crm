<?php

namespace Vital\Imobiliaria\Services;

use Illuminate\Support\Facades\Event;
use Webkul\Lead\Models\Lead;

class Funil
{
    /** Leva o lead até a etapa, se ela estiver à frente. Nunca volta e não mexe em lead encerrado. */
    public function avancar(Lead $lead, string $codigo): void
    {
        $atual = $lead->stage()->first();
        $destino = $lead->pipeline?->stages()->where('code', $codigo)->first();

        if (! $destino || ($atual && (in_array($atual->code, ['won', 'lost']) || $destino->sort_order <= $atual->sort_order))) {
            return;
        }

        Event::dispatch('lead.update.before', $lead->id);
        $lead->update(['lead_pipeline_stage_id' => $destino->id]);
        Event::dispatch('lead.update.after', $lead->refresh());
    }
}
