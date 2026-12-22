<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Vital\Imobiliaria\Models\Interesse;
use Vital\Imobiliaria\Services\Compatibilidade;

uses(DatabaseTransactions::class);

/** Cidade inventada para o resultado não depender de outros imóveis do banco. */
function interesse(array $d = []): Interesse
{
    return new Interesse(array_merge(['finalidade' => 'venda', 'cidades' => ['Cidade Teste']], $d));
}
function compativeis(Interesse $i): array
{
    return app(Compatibilidade::class)->buscar($i)->pluck('codigo')->all();
}
function naCidade(string $codigo, array $d = []): void
{
    novoImovel(array_merge(['codigo' => $codigo, 'cidade' => 'Cidade Teste'], $d));
}

it('filtra por finalidade e disponibilidade', function () {
    naCidade('OK');
    naCidade('ALUGA', ['finalidade' => 'aluguel']);
    foreach (['reservado', 'vendido', 'alugado', 'inativo'] as $s) {
        naCidade($s, ['situacao' => $s]);
    }
    expect(compativeis(interesse()))->toBe(['OK']);
});

it('filtra por cidade, tipo e mínimo de quartos', function () {
    naCidade('OK', ['quartos' => 4]);
    naCidade('POUCO', ['quartos' => 2]);
    naCidade('LOTE', ['tipo' => 'Lote', 'quartos' => 5]);
    novoImovel(['codigo' => 'LONGE', 'cidade' => 'Outra Cidade', 'quartos' => 4]);
    expect(compativeis(interesse(['tipos' => ['Casa'], 'quartos_min' => 3])))->toBe(['OK']);
});

it('aceita até 10% acima do teto, e nada além', function () {
    naCidade('DENTRO', ['valor' => 300000]);
    naCidade('LIMITE', ['valor' => 330000]);
    naCidade('CARO', ['valor' => 330001]);
    expect(compativeis(interesse(['valor_max' => 300000])))->toBe(['DENTRO', 'LIMITE']);
});

it('inclui imóvel sob consulta, depois dos que cabem no valor', function () {
    naCidade('CONSULTA', ['valor' => null]);
    naCidade('DENTRO', ['valor' => 200000]);
    expect(compativeis(interesse(['valor_max' => 300000])))->toBe(['DENTRO', 'CONSULTA']);
});

it('põe o bairro desejado na frente, sem esconder os outros', function () {
    naCidade('OUTRO', ['bairro' => 'Centro', 'valor' => 100000]);
    naCidade('DESEJADO', ['bairro' => 'Praia', 'valor' => 250000]);
    expect(compativeis(interesse(['bairros' => ['Praia'], 'valor_max' => 300000])))->toBe(['DESEJADO', 'OUTRO']);
});

it('dá nota 100 quando tudo bate', function () {
    naCidade('OK', ['bairro' => 'Praia', 'valor' => 250000]);
    expect(app(Compatibilidade::class)->buscar(interesse(['bairros' => ['Praia'], 'valor_max' => 300000]))->first()->nota)->toBe(100);
});

it('limita a quantidade de sugestões', function () {
    foreach (range(1, 15) as $n) {
        naCidade("N$n");
    }
    expect(app(Compatibilidade::class)->buscar(interesse(), 10))->toHaveCount(10);
});
