<?php

namespace Vital\Imobiliaria\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vital\Imobiliaria\Contracts\Mensagem as MensagemContract;
use Webkul\Contact\Models\PersonProxy;
use Webkul\Lead\Models\LeadProxy;
use Webkul\User\Models\UserProxy;

class Mensagem extends Model implements MensagemContract
{
    public const SITUACOES = ['recebida' => 'Recebida', 'enviando' => 'Enviando', 'enviada' => 'Enviada', 'entregue' => 'Entregue', 'lida' => 'Lida', 'falhou' => 'Não enviada', 'incerta' => 'Envio não confirmado'];

    /** Tipos que o CRM ainda não abre. */
    public const TIPOS = ['imagem' => 'Foto', 'audio' => 'Áudio', 'video' => 'Vídeo', 'documento' => 'Documento', 'figurinha' => 'Figurinha', 'local' => 'Localização', 'contato' => 'Contato', 'outro' => 'Mensagem'];

    protected $table = 'whatsapp_mensagens';

    protected $fillable = ['externo_id', 'person_id', 'lead_id', 'user_id', 'imovel_id', 'telefone', 'direcao', 'tipo', 'texto', 'situacao', 'enviada_em'];

    protected $casts = ['enviada_em' => 'datetime'];

    public function person(): BelongsTo
    {
        return $this->belongsTo(PersonProxy::modelClass());
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(LeadProxy::modelClass());
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass(), 'user_id');
    }
}
