<?php

namespace Vital\Imobiliaria\Repositories;

use Vital\Imobiliaria\Contracts\Imovel;
use Webkul\Core\Eloquent\Repository;

class ImovelRepository extends Repository
{
    public function model(): string
    {
        return Imovel::class;
    }
}
