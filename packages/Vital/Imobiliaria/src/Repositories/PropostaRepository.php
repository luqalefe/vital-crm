<?php

namespace Vital\Imobiliaria\Repositories;

use Vital\Imobiliaria\Contracts\Proposta;
use Webkul\Core\Eloquent\Repository;

class PropostaRepository extends Repository
{
    public function model(): string
    {
        return Proposta::class;
    }
}
