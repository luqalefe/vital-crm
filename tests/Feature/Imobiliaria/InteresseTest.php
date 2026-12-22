<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Vital\Imobiliaria\Models\Interesse;

uses(DatabaseTransactions::class);

beforeEach(fn () => $this->actingAs(getDefaultAdmin(), 'user'));

it('salva o que o cliente procura e atualiza no mesmo registro', function () {
    $lead = novoLead();
    $url = route('admin.imobiliaria.interesses.update', $lead->id);
    $this->put($url, ['finalidade' => 'venda', 'tipos' => ['Casa', 'Apartamento'], 'cidades' => ['Marataízes'], 'bairros' => 'Praia, Centro , ', 'quartos_min' => 2, 'valor_max' => 500000])->assertSessionHasNoErrors()->assertRedirect();
    $this->put($url, ['finalidade' => 'aluguel', 'valor_max' => 2000])->assertSessionHasNoErrors();
    $i = Interesse::where('lead_id', $lead->id)->get();
    expect($i)->toHaveCount(1)->and($i[0]->finalidade)->toBe('aluguel')->and((float) $i[0]->valor_max)->toBe(2000.0);
});

it('separa os bairros digitados com vírgula', function () {
    $lead = novoLead();
    $this->put(route('admin.imobiliaria.interesses.update', $lead->id), ['finalidade' => 'venda', 'bairros' => 'Praia, Centro , ']);
    expect(Interesse::where('lead_id', $lead->id)->first()->bairros)->toBe(['Praia', 'Centro']);
});

it('exige a finalidade', function () {
    $this->put(route('admin.imobiliaria.interesses.update', novoLead()->id), ['valor_max' => 10])->assertSessionHasErrors('finalidade');
});

it('some junto com o lead', function () {
    $lead = novoLead();
    Interesse::create(['lead_id' => $lead->id, 'finalidade' => 'venda']);
    $lead->delete();
    expect(Interesse::where('lead_id', $lead->id)->exists())->toBeFalse();
});

it('corretor individual não altera lead de outro', function () {
    $lead = novoLead();
    $this->actingAs(novoCorretor(null, 'individual'), 'user');
    $this->put(route('admin.imobiliaria.interesses.update', $lead->id), ['finalidade' => 'venda'])->assertNotFound();
    expect(Interesse::where('lead_id', $lead->id)->exists())->toBeFalse();
});
