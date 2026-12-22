<?php

namespace Vital\Imobiliaria\Providers;

use Konekt\Concord\BaseModuleServiceProvider;
use Vital\Imobiliaria\Models\Captacao;
use Vital\Imobiliaria\Models\Corretor;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Interesse;
use Vital\Imobiliaria\Models\Mensagem;
use Vital\Imobiliaria\Models\Proposta;
use Vital\Imobiliaria\Models\Visita;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [Imovel::class, Interesse::class, Visita::class, Proposta::class, Mensagem::class, Corretor::class, Captacao::class];
}
