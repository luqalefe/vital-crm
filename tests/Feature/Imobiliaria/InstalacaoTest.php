<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Models\Type;

uses(DatabaseTransactions::class);

it('cria os funis de venda e locação com as etapas na ordem', function (string $nome) {
    expect(funil($nome)->stages()->orderBy('sort_order')->pluck('code')->all())
        ->toBe(['new', 'contato', 'visita', 'proposta', 'documentacao', 'won', 'lost']);
})->with(['Venda', 'Locação']);

it('deixa a venda como único funil padrão', function () {
    funil('Venda');
    expect(Pipeline::where('is_default', 1)->pluck('name')->all())->toBe(['Venda']);
});

it('cria origens e tipos usados pela imobiliária', function () {
    funil('Venda');
    expect(Source::pluck('name'))->toContain('Site', 'WhatsApp', 'Instagram', 'Indicação', 'Placa', 'Portal')
        ->and(Type::pluck('name'))->toContain('Compra', 'Locação');
});

it('pode rodar de novo sem duplicar nem apagar nada', function () {
    funil('Venda');
    $antes = [Pipeline::count(), Source::count(), Type::count()];
    funil('Venda');
    expect([Pipeline::count(), Source::count(), Type::count()])->toBe($antes);
});

it('não troca o funil padrão escolhido depois pela equipe', function () {
    $locacao = funil('Locação');
    Pipeline::query()->update(['is_default' => 0]);
    $locacao->update(['is_default' => 1]);
    funil('Venda');
    expect(Pipeline::where('is_default', 1)->pluck('name')->all())->toBe(['Locação']);
});

it('deixa o painel em português', function () {
    funil('Venda');
    expect(core()->getConfigData('general.general.locale_settings.locale'))->toBe('pt_BR');
});
