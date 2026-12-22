<?php

namespace Vital\Imobiliaria\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vital\Imobiliaria\Contracts\Corretor as CorretorContract;
use Webkul\User\Models\UserProxy;

/** Número de WhatsApp autorizado a cadastrar imóveis em nome de um usuário. */
class Corretor extends Model implements CorretorContract
{
    protected $table = 'whatsapp_corretores';

    protected $fillable = ['user_id', 'telefone'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass());
    }

    public function pode(string $permissao): bool
    {
        $u = $this->user;

        return $u && $u->status && $u->role && ($u->role->permission_type === 'all' || $u->hasPermission($permissao));
    }
}
