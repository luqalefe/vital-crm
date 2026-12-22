<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Vital\Imobiliaria\Models\Imovel;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->arquivo = tempnam(sys_get_temp_dir(), 'imo');
    $this->importar = function (array $itens, array $opcoes = []) {
        file_put_contents($this->arquivo, json_encode($itens));

        return $this->artisan('imobiliaria:importar', ['arquivo' => $this->arquivo] + $opcoes);
    };
    $this->item = fn (array $d = []) => array_merge(['codigo' => 990001, 'finalidade' => 'venda', 'tipo' => 'Casa', 'titulo' => 'Do site', 'valor' => 350000, 'condominio' => 0,
        'cidade' => 'Piúma', 'bairro' => 'Centro', 'quartos' => 3, 'suites' => 1, 'banheiros' => 2, 'vagas' => 1, 'area' => 120.5, 'destaque' => true, 'fotos' => ['https://a.test/1.jpg']], $d);
});
afterEach(fn () => @unlink($this->arquivo));

it('importa o catálogo do site', function () {
    ($this->importar)([($this->item)(), ($this->item)(['codigo' => 990002, 'valor' => 0])])->assertSuccessful();
    $a = Imovel::where('codigo', '990001')->first();
    expect($a->titulo)->toBe('Do site')->and($a->fotos)->toBe(['https://a.test/1.jpg'])->and($a->situacao)->toBe('disponivel')
        ->and(Imovel::where('codigo', '990002')->first()->valor)->toBeNull();
});

it('atualiza sem duplicar e sem apagar o que a equipe preencheu', function () {
    ($this->importar)([($this->item)()])->assertSuccessful();
    $dono = novaPessoa()->id;
    Imovel::where('codigo', '990001')->first()->update(['situacao' => 'reservado', 'endereco' => 'Rua A', 'proprietario_id' => $dono, 'comissao' => 6]);
    ($this->importar)([($this->item)(['valor' => 300000])])->assertSuccessful();
    $i = Imovel::where('codigo', '990001')->get();
    expect($i)->toHaveCount(1)->and((float) $i[0]->valor)->toBe(300000.0)->and($i[0]->situacao)->toBe('reservado')
        ->and($i[0]->endereco)->toBe('Rua A')->and($i[0]->proprietario_id)->toBe($dono)->and((float) $i[0]->comissao)->toBe(6.0);
});

it('pula item inválido e avisa', function () {
    ($this->importar)([($this->item)(), ($this->item)(['codigo' => 990003, 'finalidade' => 'permuta'])])->expectsOutputToContain('990003')->assertSuccessful();
    expect(Imovel::where('codigo', '990003')->exists())->toBeFalse()->and(Imovel::where('codigo', '990001')->exists())->toBeTrue();
});

it('só desativa ausentes quando pedido, e nunca os reservados', function () {
    novoImovel(['codigo' => 'SUMIU']);
    novoImovel(['codigo' => 'SUMIU-R', 'situacao' => 'reservado']);
    ($this->importar)([($this->item)()])->assertSuccessful();
    expect(Imovel::where('codigo', 'SUMIU')->value('situacao'))->toBe('disponivel');
    ($this->importar)([($this->item)()], ['--desativar-ausentes' => true])->assertSuccessful();
    expect(Imovel::where('codigo', 'SUMIU')->value('situacao'))->toBe('inativo')->and(Imovel::where('codigo', 'SUMIU-R')->value('situacao'))->toBe('reservado');
});

it('falha sem mexer em nada se o arquivo for ruim ou vazio', function (string $conteudo) {
    novoImovel(['codigo' => 'FICA']);
    file_put_contents($this->arquivo, $conteudo);
    $this->artisan('imobiliaria:importar', ['arquivo' => $this->arquivo, '--desativar-ausentes' => true])->assertFailed();
    expect(Imovel::where('codigo', 'FICA')->value('situacao'))->toBe('disponivel');
})->with(['isto não é json', '[]']);
