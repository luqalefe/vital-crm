<?php

namespace Vital\Imobiliaria\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Webkul\Core\Models\CoreConfig;

class Marca extends Command
{
    protected $signature = 'imobiliaria:marca';

    protected $description = 'Aplica o logo, o ícone e a cor da imobiliária. Substitui o que foi escolhido em Configuração.';

    public function handle(): int
    {
        foreach (['logo', 'icone'] as $arquivo) {
            Storage::put("marca/$arquivo.png", file_get_contents(__DIR__."/../Resources/marca/$arquivo.png"));
        }

        foreach ([
            'general.general.admin_logo.logo_image' => 'marca/logo.png',
            'general.general.admin_logo.favicon_image' => 'marca/icone.png',
            // A tela de entrada do Krayin lê o ícone desta outra chave.
            'general.design.admin_logo.favicon' => 'marca/icone.png',
            'general.settings.menu_color.brand_color' => '#04203f',
        ] as $codigo => $valor) {
            CoreConfig::updateOrCreate(['code' => $codigo], ['value' => $valor]);
        }
        $this->info('Marca aplicada.');

        return self::SUCCESS;
    }
}
