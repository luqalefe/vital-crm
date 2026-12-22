<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Vital\Imobiliaria\Models\Proposta;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->actingAs(getDefaultAdmin(), 'user');
    $this->lead = novoLead();
    $this->imovel = novoImovel(['valor' => 400000, 'comissao' => 5]);
    $this->propor = function (float $valor = 380000, $lead = null) {
        $lead ??= $this->lead;
        $this->post(route('admin.imobiliaria.propostas.store', $lead->id), ['imovel_id' => $this->imovel->id, 'valor' => $valor, 'condicoes' => 'Entrada e financiamento'])->assertSessionHasNoErrors();

        return Proposta::where('lead_id', $lead->id)->latest('id')->first();
    };
    $this->aceitar = fn ($p) => $this->put(route('admin.imobiliaria.propostas.aceitar', $p->id));
    $this->mover = function (string $codigo) {
        $etapa = $this->lead->pipeline->stages()->where('code', $codigo)->first();
        $this->putJson(route('admin.leads.stage.update', $this->lead->id), ['lead_pipeline_stage_id' => $etapa->id])->assertOk();
    };
});

it('registra a proposta e avança o funil', function () {
    $p = ($this->propor)();
    expect($p->situacao)->toBe('enviada')->and((float) $p->valor)->toBe(380000.0)->and(etapa($this->lead))->toBe('proposta')
        ->and($this->imovel->refresh()->situacao)->toBe('disponivel');
});

it('recusa valor zero e imóvel indisponível', function () {
    $url = route('admin.imobiliaria.propostas.store', $this->lead->id);
    $this->post($url, ['imovel_id' => $this->imovel->id, 'valor' => 0])->assertSessionHasErrors('valor');
    $this->imovel->update(['situacao' => 'reservado']);
    $this->post($url, ['imovel_id' => $this->imovel->id, 'valor' => 10])->assertSessionHasErrors('imovel_id');
    expect(Proposta::count())->toBe(0);
});

it('aceitar reserva o imóvel, calcula a comissão e atualiza o lead', function () {
    ($this->aceitar)($p = ($this->propor)())->assertSessionHasNoErrors();
    $p->refresh();
    expect($p->situacao)->toBe('aceita')->and((float) $p->comissao_valor)->toBe(19000.0)->and($p->respondida_em)->not->toBeNull()
        ->and($this->imovel->refresh()->situacao)->toBe('reservado')
        ->and((float) $this->lead->refresh()->lead_value)->toBe(380000.0)->and(etapa($this->lead))->toBe('documentacao');
});

it('deixa a comissão vazia quando o imóvel não tem percentual', function () {
    $this->imovel->update(['comissao' => null]);
    ($this->aceitar)($p = ($this->propor)());
    expect($p->refresh()->comissao_valor)->toBeNull();
});

it('aceitar uma recusa as outras do mesmo imóvel', function () {
    $a = ($this->propor)(380000);
    $b = ($this->propor)(390000, novoLead());
    ($this->aceitar)($b);
    expect($a->refresh()->situacao)->toBe('recusada')->and($b->refresh()->situacao)->toBe('aceita');
    ($this->aceitar)($a)->assertSessionHasErrors('proposta');
    expect(Proposta::where('situacao', 'aceita')->count())->toBe(1);
});

it('recusar não mexe no imóvel', function () {
    $p = ($this->propor)();
    $this->put(route('admin.imobiliaria.propostas.recusar', $p->id))->assertSessionHasNoErrors();
    expect($p->refresh()->situacao)->toBe('recusada')->and($this->imovel->refresh()->situacao)->toBe('disponivel');
});

it('lead ganho fecha o imóvel conforme a finalidade', function (string $finalidade, string $esperado) {
    $this->imovel->update(['finalidade' => $finalidade]);
    ($this->aceitar)(($this->propor)());
    ($this->mover)('won');
    expect($this->imovel->refresh()->situacao)->toBe($esperado);
})->with([['venda', 'vendido'], ['aluguel', 'alugado']]);

it('lead perdido libera a reserva e cancela a proposta', function () {
    ($this->aceitar)($p = ($this->propor)());
    ($this->mover)('lost');
    expect($this->imovel->refresh()->situacao)->toBe('disponivel')->and($p->refresh()->situacao)->toBe('cancelada');
});

it('lead perdido sem proposta aceita não mexe em imóvel reservado por outro', function () {
    $minha = ($this->propor)();
    ($this->aceitar)(($this->propor)(400000, novoLead()));
    ($this->mover)('lost');
    expect($this->imovel->refresh()->situacao)->toBe('reservado')->and($minha->refresh()->situacao)->toBe('recusada');
});

it('exige permissão para responder proposta', function () {
    $p = ($this->propor)();
    $this->actingAs(novoCorretor(['propostas', 'propostas.create', 'leads', 'leads.view']), 'user');
    ($this->aceitar)($p)->assertUnauthorized();
    expect($p->refresh()->situacao)->toBe('enviada');
});

it('corretor individual não propõe nem aceita em lead alheio', function () {
    $p = ($this->propor)();
    $this->actingAs(novoCorretor(null, 'individual'), 'user');
    $this->post(route('admin.imobiliaria.propostas.store', $this->lead->id), ['imovel_id' => $this->imovel->id, 'valor' => 10])->assertNotFound();
    ($this->aceitar)($p)->assertNotFound();
    expect($this->get(route('admin.imobiliaria.propostas.index'), ['X-Requested-With' => 'XMLHttpRequest'])->json('records'))->toHaveCount(0);
});

it('apagar o lead libera o imóvel reservado', function () {
    ($this->aceitar)(($this->propor)());
    $this->deleteJson(route('admin.leads.delete', $this->lead->id))->assertOk();
    expect($this->imovel->refresh()->situacao)->toBe('disponivel');
});
