<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Vital\Imobiliaria\Models\Interesse;

uses(DatabaseTransactions::class);

beforeEach(fn () => $this->actingAs(getDefaultAdmin(), 'user'));

it('abre cada tela', function (string $rota) {
    $this->get(route($rota))->assertOk();
})->with(['admin.imobiliaria.imoveis.index', 'admin.imobiliaria.imoveis.create', 'admin.imobiliaria.visitas.index', 'admin.imobiliaria.propostas.index']);

it('mostra os módulos no menu só para quem tem permissão', function () {
    $this->get(route('admin.imobiliaria.imoveis.index'))->assertSee(route('admin.imobiliaria.propostas.index'));
    $this->actingAs(novoCorretor(['imoveis']), 'user');
    $this->get(route('admin.imobiliaria.imoveis.index'))->assertOk()->assertDontSee(route('admin.imobiliaria.propostas.index'));
});

it('a página do lead mostra interesse, compatíveis, visitas e propostas', function () {
    $lead = novoLead();
    $i = novoImovel(['cidade' => 'Cidade Teste']);
    Interesse::create(['lead_id' => $lead->id, 'finalidade' => 'venda', 'cidades' => ['Cidade Teste']]);
    $this->get(route('admin.leads.view', $lead->id))->assertOk()->assertSee('O que o cliente procura')->assertSee($i->codigo)->assertSee('Agendar visita')->assertSee('Registrar proposta');
});

it('esconde do painel as ações sem permissão', function () {
    $lead = novoLead();
    $this->actingAs(novoCorretor(['leads', 'leads.view']), 'user');
    $this->get(route('admin.leads.view', $lead->id))->assertOk()->assertDontSee('Agendar visita')->assertDontSee('Registrar proposta');
});

it('não deixa texto de fora virar código na tela', function () {
    $lead = novoLead();
    $i = novoImovel(['titulo' => '<script>alert(1)</script>{{ constructor }}', 'cidade' => 'Cidade Teste']);
    Interesse::create(['lead_id' => $lead->id, 'finalidade' => 'venda', 'cidades' => ['Cidade Teste']]);
    foreach ([route('admin.imobiliaria.imoveis.view', $i->id), route('admin.imobiliaria.imoveis.edit', $i->id), route('admin.leads.view', $lead->id)] as $url) {
        $html = $this->get($url)->assertOk()->assertDontSee('<script>alert(1)</script>', false)->content();
        // O Vue interpreta chaves duplas: o conteúdo precisa estar dentro de v-pre.
        expect(strpos($html, 'v-pre data-imobiliaria'))->not->toBeFalse()->toBeLessThan(strpos($html, 'constructor') ?: PHP_INT_MAX);
    }
});

it('já deixa marcado o imóvel que o cliente pediu, mesmo havendo outro mais barato', function () {
    $lead = novoLead();
    novoImovel(['cidade' => 'Cidade Teste', 'valor' => 100]);
    $pedido = novoImovel(['cidade' => 'Cidade Teste', 'valor' => 900]);
    Interesse::create(['lead_id' => $lead->id, 'imovel_id' => $pedido->id, 'finalidade' => 'venda', 'cidades' => ['Cidade Teste']]);
    $html = $this->get(route('admin.leads.view', $lead->id))->assertSee('Pedido pelo cliente')->content();
    expect(substr_count($html, "<option value=\"{$pedido->id}\" selected"))->toBe(2);
});
