<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Proposta;

uses(DatabaseTransactions::class);

function dadosImovel(array $d = []): array
{
    return array_merge(['codigo' => 'NOVO-1', 'finalidade' => 'venda', 'tipo' => 'Casa', 'titulo' => 'Casa com quintal', 'situacao' => 'disponivel',
        'valor' => '450000.50', 'cidade' => 'Cachoeiro de Itapemirim', 'bairro' => 'Gilberto Machado', 'quartos' => 3], $d);
}

beforeEach(fn () => $this->actingAs(getDefaultAdmin(), 'user'));

it('cadastra um imóvel', function () {
    $this->post(route('admin.imobiliaria.imoveis.store'), dadosImovel())->assertSessionHasNoErrors()->assertRedirect();
    $i = Imovel::where('codigo', 'NOVO-1')->firstOrFail();
    expect((float) $i->valor)->toBe(450000.5)->and($i->quartos)->toBe(3)->and($i->suites)->toBe(0);
});

it('recusa dados inválidos', function (array $erro, string $campo) {
    $this->post(route('admin.imobiliaria.imoveis.store'), dadosImovel($erro))->assertSessionHasErrors($campo);
    expect(Imovel::where('titulo', 'Casa com quintal')->exists())->toBeFalse();
})->with([
    'sem código' => [['codigo' => ''], 'codigo'], 'finalidade desconhecida' => [['finalidade' => 'troca'], 'finalidade'],
    'situação desconhecida' => [['situacao' => 'perdido'], 'situacao'], 'valor negativo' => [['valor' => -1], 'valor'],
    'sem cidade' => [['cidade' => ''], 'cidade'], 'comissão acima de 100' => [['comissao' => 101], 'comissao'],
    'proprietário inexistente' => [['proprietario_id' => 99999999], 'proprietario_id'],
    'foto que não é link seguro' => [['fotos' => 'javascript:alert(1)'], 'fotos.0'],
]);

it('não aceita código repetido, mas deixa salvar o próprio', function () {
    $a = novoImovel(['codigo' => 'NOVO-1']);
    $this->post(route('admin.imobiliaria.imoveis.store'), dadosImovel())->assertSessionHasErrors('codigo');
    $this->put(route('admin.imobiliaria.imoveis.update', $a->id), dadosImovel(['titulo' => 'Mudou']))->assertSessionHasNoErrors();
    expect($a->refresh()->titulo)->toBe('Mudou');
});

it('aceita imóvel sem preço e mostra sob consulta', function () {
    $i = novoImovel(['valor' => null]);
    $this->get(route('admin.imobiliaria.imoveis.view', $i->id))->assertOk()->assertSee('Sob consulta');
});

it('guarda uma foto por linha', function () {
    $this->post(route('admin.imobiliaria.imoveis.store'), dadosImovel(['fotos' => "https://a.test/1.jpg\n\nhttps://a.test/2.jpg"]))->assertSessionHasNoErrors();
    expect(Imovel::where('codigo', 'NOVO-1')->first()->fotos)->toBe(['https://a.test/1.jpg', 'https://a.test/2.jpg']);
});

it('exclui imóvel sem histórico e protege o que tem proposta', function () {
    $livre = novoImovel();
    $preso = novoImovel();
    Proposta::create(['lead_id' => novoLead()->id, 'imovel_id' => $preso->id, 'user_id' => getDefaultAdmin()->id, 'valor' => 1, 'situacao' => 'enviada']);
    $this->deleteJson(route('admin.imobiliaria.imoveis.delete', $livre->id))->assertOk();
    $this->deleteJson(route('admin.imobiliaria.imoveis.delete', $preso->id))->assertStatus(422);
    expect(Imovel::find($livre->id))->toBeNull()->and(Imovel::find($preso->id))->not->toBeNull();
});

it('respeita as permissões do papel', function () {
    $i = novoImovel();
    $this->actingAs(novoCorretor(['imoveis', 'imoveis.view']), 'user');
    $this->get(route('admin.imobiliaria.imoveis.view', $i->id))->assertOk();
    $this->get(route('admin.imobiliaria.imoveis.create'))->assertUnauthorized();
    $this->post(route('admin.imobiliaria.imoveis.store'), dadosImovel())->assertUnauthorized();
    $this->put(route('admin.imobiliaria.imoveis.update', $i->id), dadosImovel())->assertUnauthorized();
    $this->deleteJson(route('admin.imobiliaria.imoveis.delete', $i->id))->assertUnauthorized();
});

it('só mostra endereço e proprietário a quem tem permissão', function () {
    $dono = novaPessoa(['name' => 'Dona Sigilosa']);
    $i = novoImovel(['endereco' => 'Rua Secreta, 10', 'proprietario_id' => $dono->id]);
    $url = route('admin.imobiliaria.imoveis.view', $i->id);
    $this->get($url)->assertSee('Rua Secreta')->assertSee('Dona Sigilosa');
    $this->actingAs(novoCorretor(['imoveis', 'imoveis.view', 'imoveis.edit']), 'user');
    $this->get($url)->assertOk()->assertDontSee('Rua Secreta')->assertDontSee('Dona Sigilosa');
    $this->get(route('admin.imobiliaria.imoveis.edit', $i->id))->assertOk()->assertDontSee('Rua Secreta')->assertDontSee('Dona Sigilosa');
});

it('não deixa apagar nem trocar dado sigiloso sem permissão', function () {
    $dono = novaPessoa();
    $i = novoImovel(['codigo' => 'NOVO-1', 'endereco' => 'Rua Secreta, 10', 'proprietario_id' => $dono->id]);
    $this->actingAs(novoCorretor(['imoveis', 'imoveis.edit']), 'user');
    $this->put(route('admin.imobiliaria.imoveis.update', $i->id), dadosImovel(['endereco' => 'Outra', 'proprietario_id' => novaPessoa()->id]))->assertSessionHasNoErrors();
    expect($i->refresh()->endereco)->toBe('Rua Secreta, 10')->and($i->proprietario_id)->toBe($dono->id);
});

it('lista os imóveis na grade e filtra por texto', function () {
    novoImovel(['codigo' => 'ACHE-ME', 'titulo' => 'Unico na lista']);
    novoImovel(['codigo' => 'OUTRO-X']);
    $r = $this->get(route('admin.imobiliaria.imoveis.index', ['filters' => ['all' => ['ACHE-ME']]]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    expect(collect($r->json('records'))->pluck('codigo')->all())->toBe(['ACHE-ME']);
});

it('manda visitante para o login', function () {
    auth()->guard('user')->logout();
    $this->get(route('admin.imobiliaria.imoveis.index'))->assertRedirect(route('admin.session.create'));
});
