<?php

namespace Vital\Imobiliaria\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Webkul\Core\Models\CoreConfig;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Models\Type;

class Instalar extends Command
{
    protected $signature = 'imobiliaria:instalar';

    protected $description = 'Cria funis, origens e tipos da imobiliária. Pode rodar mais de uma vez.';

    private const ETAPAS = [
        'new' => ['Novo', 10], 'contato' => ['Em contato', 25], 'visita' => ['Visita', 45], 'proposta' => ['Proposta', 65],
        'documentacao' => ['Documentação', 90], 'won' => ['Ganho', 100], 'lost' => ['Perdido', 0],
    ];

    public function handle(): int
    {
        DB::transaction(function () {
            $primeiraVez = ! Pipeline::where('name', 'Venda')->exists();

            foreach (['Venda', 'Locação'] as $nome) {
                $funil = Pipeline::firstOrCreate(['name' => $nome], ['is_default' => 0, 'rotten_days' => 30]);
                $ordem = 0;
                foreach (self::ETAPAS as $codigo => [$rotulo, $chance]) {
                    $funil->stages()->firstOrCreate(['code' => $codigo], ['name' => $rotulo, 'probability' => $chance, 'sort_order' => ++$ordem]);
                }
            }

            if ($primeiraVez) {
                Pipeline::query()->update(['is_default' => 0]);
                Pipeline::where('name', 'Venda')->update(['is_default' => 1]);
            }

            foreach (['Site', 'WhatsApp', 'Instagram', 'Indicação', 'Placa', 'Portal'] as $n) {
                Source::firstOrCreate(['name' => $n]);
            }
            foreach (['Compra', 'Locação'] as $n) {
                Type::firstOrCreate(['name' => $n]);
            }
            CoreConfig::firstOrCreate(['code' => 'general.general.locale_settings.locale'], ['value' => 'pt_BR']);
        });
        $this->info('Imobiliária pronta: funis Venda e Locação, origens e tipos.');

        return self::SUCCESS;
    }
}
