<?php

namespace Vital\Imobiliaria\Repositories;

use Vital\Imobiliaria\Contracts\Visita;
use Webkul\Core\Eloquent\Repository;

class VisitaRepository extends Repository
{
    public function model(): string
    {
        return Visita::class;
    }
}
