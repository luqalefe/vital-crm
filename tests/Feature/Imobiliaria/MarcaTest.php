<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Webkul\Core\Models\CoreConfig;

uses(DatabaseTransactions::class);

beforeEach(function () {
    Storage::fake('public');
    config(['filesystems.default' => 'public']);
    $this->artisan('imobiliaria:marca')->assertSuccessful();
});

it('grava o logo, o ícone e a cor nos campos do próprio Krayin', function () {
    $valor = fn ($c) => CoreConfig::where('code', $c)->value('value');

    Storage::disk('public')->assertExists([$valor('general.general.admin_logo.logo_image'), $valor('general.general.admin_logo.favicon_image')]);
    expect($valor('general.settings.menu_color.brand_color'))->toBe('#04203f')
        ->and($valor('general.design.admin_logo.favicon'))->toBe($valor('general.general.admin_logo.favicon_image'));
});

it('pode rodar de novo sem duplicar configurações', function () {
    $antes = CoreConfig::count();
    $this->artisan('imobiliaria:marca')->assertSuccessful();
    expect(CoreConfig::count())->toBe($antes);
});

it('mostra a marca na tela de entrada', function () {
    $this->get(route('admin.session.create'))->assertOk()->assertSee('marca/logo.png')->assertSee('marca/icone.png')
        ->assertSee('--brand-color: #04203f', false)->assertSee('data-marca', false);
});

it('mostra a marca no painel e mantém o botão de modo escuro funcionando', function () {
    test()->actingAs(novoCorretor(null, 'global'), 'user');
    // O Krayin procura #logo-image ao trocar de tema; com logo próprio ele não existiria.
    $this->get(route('admin.imobiliaria.imoveis.index'))->assertOk()->assertSee('marca/logo.png')
        ->assertSee('data-marca', false)->assertSee('id="logo-image"', false);
});

it('usa o logo da imobiliária nos e-mails', function () {
    $html = view('admin::emails.layout', ['slot' => 'Olá'])->render();
    expect($html)->toContain('marca/logo.png')->toContain('Olá')->not->toContain('assets/logo-');
});
