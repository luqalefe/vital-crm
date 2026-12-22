<?php

namespace Vital\Imobiliaria\Repositories;

use Vital\Imobiliaria\Contracts\Interesse;
use Webkul\Core\Eloquent\Repository;

class InteresseRepository extends Repository
{
    public function model(): string
    {
        return Interesse::class;
    }
}
