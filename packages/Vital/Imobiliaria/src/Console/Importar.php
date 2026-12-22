<?php

namespace Vital\Imobiliaria\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Vital\Imobiliaria\Models\Imovel;

class Importar extends Command
{
    protected $signature = 'imobiliaria:importar {arquivo : JSON do catálogo do site} {--desativar-ausentes : Marca como inativo o disponível que saiu do catálogo}';

    protected $description = 'Importa ou atualiza imóveis, sem mexer em situação, endereço, proprietário e comissão.';

    /** Únicos campos que o site pode alterar. */
    private const CAMPOS = ['finalidade', 'tipo', 'titulo', 'valor', 'condominio', 'cidade', 'bairro', 'quartos', 'suites', 'banheiros', 'vagas', 'area', 'destaque', 'fotos'];

    public function handle(): int
    {
        $itens = is_readable($this->argument('arquivo')) ? json_decode(file_get_contents($this->argument('arquivo')), true) : null;
        if (! is_array($itens) || ! $itens || ! array_is_list($itens)) {
            $this->error('Arquivo vazio ou inválido. Nada foi alterado.');

            return self::FAILURE;
        }

        $n = ['novos' => 0, 'atualizados' => 0, 'pulados' => 0, 'desativados' => 0];
        DB::transaction(function () use ($itens, &$n) {
            $vistos = [];
            foreach ($itens as $item) {
                $item = is_array($item) ? $item : [];
                $codigo = (string) ($item['codigo'] ?? '');
                if ($codigo !== '') {
                    $vistos[] = $codigo;
                }
                $v = Validator::make($item, [
                    'codigo' => 'required', 'finalidade' => 'required|in:venda,aluguel', 'tipo' => 'required|string|max:40', 'titulo' => 'required|string|max:255',
                    'cidade' => 'required|string|max:80', 'bairro' => 'nullable|string|max:80', 'valor' => 'nullable|numeric|min:0|max:9999999999', 'fotos' => 'nullable|array', 'fotos.*' => 'url:https',
                ]);
                if ($v->fails()) {
                    $this->warn("Pulado {$codigo}: ".$v->errors()->first());
                    $n['pulados']++;

                    continue;
                }
                $dados = array_intersect_key($item, array_flip(self::CAMPOS));
                foreach (['valor', 'condominio', 'area'] as $c) {
                    $dados[$c] = ($dados[$c] ?? 0) ?: null;
                }
                foreach (['quartos', 'suites', 'banheiros', 'vagas'] as $c) {
                    $dados[$c] = (int) ($dados[$c] ?? 0);
                }
                $imovel = Imovel::updateOrCreate(['codigo' => $codigo], $dados);
                $n[$imovel->wasRecentlyCreated ? 'novos' : 'atualizados']++;
            }
            if ($this->option('desativar-ausentes')) {
                $n['desativados'] = Imovel::where('situacao', 'disponivel')->whereNotIn('codigo', $vistos)->update(['situacao' => 'inativo']);
            }
        });
        $this->info(collect($n)->map(fn ($v, $k) => "$v $k")->implode(', ').'.');

        return self::SUCCESS;
    }
}
