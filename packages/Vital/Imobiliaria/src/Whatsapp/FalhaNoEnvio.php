<?php

namespace Vital\Imobiliaria\Whatsapp;

use RuntimeException;

class FalhaNoEnvio extends RuntimeException
{
    /** @param bool $incerta o provedor pode ter enviado mesmo sem responder. */
    public function __construct(string $mensagem, public readonly bool $incerta = false)
    {
        parent::__construct($mensagem);
    }
}
