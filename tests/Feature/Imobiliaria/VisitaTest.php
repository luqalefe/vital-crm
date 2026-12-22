<?php

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Vital\Imobiliaria\Models\Visita;
use Webkul\Activity\Models\Activity;

uses(DatabaseTransactions::class);

beforeEach(function () {
    Carbon::setTestNow('2027-01-11 09:00:00');
    $this->corretor = novoCorretor();
    $this->actingAs(getDefaultAdmin(), 'user');
    $this->lead = novoLead();
    $this->imovel = novoImovel(['titulo' => 'Casa da visita']);
    $this->agendar = fn (array $d = [], $lead = null) => $this->post(route('admin.imobiliaria.visitas.store', ($lead ?? $this->lead)->id), array_merge(
        ['imovel_id' => $this->imovel->id, 'user_id' => $this->corretor->id, 'inicio' => '2027-01-12T14:00', 'duracao' => 60], $d));
});
afterEach(fn () => Carbon::setTestNow());

it('agenda a visita e cria a atividade no calendário', function () {
    ($this->agendar)()->assertSessionHasNoErrors()->assertRedirect();
    $v = Visita::where('lead_id', $this->lead->id)->firstOrFail();
    $a = Activity::findOrFail($v->activity_id);
    expect($v->situacao)->toBe('agendada')->and($v->fim->format('H:i'))->toBe('15:00')
        ->and($a->type)->toBe('meeting')->and($a->user_id)->toBe($this->corretor->id)
        ->and($a->schedule_from->format('Y-m-d H:i'))->toBe('2027-01-12 14:00')
        ->and($a->leads->pluck('id')->all())->toBe([$this->lead->id])->and($a->title)->toContain($this->imovel->codigo);
});

it('avança o funil para visita, sem nunca voltar', function () {
    ($this->agendar)();
    expect(etapa($this->lead))->toBe('visita');
    $proposta = $this->lead->pipeline->stages()->where('code', 'proposta')->first();
    $this->lead->update(['lead_pipeline_stage_id' => $proposta->id]);
    ($this->agendar)(['inicio' => '2027-01-13T14:00']);
    expect(etapa($this->lead))->toBe('proposta');
});

it('recusa horário no passado', function () {
    ($this->agendar)(['inicio' => '2027-01-11T08:59'])->assertSessionHasErrors('inicio');
});

it('recusa imóvel que não está disponível', function () {
    $this->imovel->update(['situacao' => 'vendido']);
    ($this->agendar)()->assertSessionHasErrors('imovel_id');
    expect(Visita::count())->toBe(0)->and(Activity::where('title', 'like', '%'.$this->imovel->codigo.'%')->exists())->toBeFalse();
});

it('não deixa o corretor em dois lugares ao mesmo tempo', function (string $inicio, bool $choca) {
    ($this->agendar)();
    $r = ($this->agendar)(['inicio' => $inicio], novoLead());
    $choca ? $r->assertSessionHasErrors('inicio') : $r->assertSessionHasNoErrors();
})->with([
    'mesmo horário' => ['2027-01-12T14:00', true], 'começa no meio' => ['2027-01-12T14:30', true], 'termina no meio' => ['2027-01-12T13:30', true],
    'logo depois' => ['2027-01-12T15:00', false], 'logo antes' => ['2027-01-12T13:00', false],
]);

it('permite outro corretor no mesmo horário', function () {
    ($this->agendar)();
    ($this->agendar)(['user_id' => novoCorretor()->id], novoLead())->assertSessionHasNoErrors();
});

it('registra o retorno e conclui a atividade', function () {
    ($this->agendar)();
    $v = Visita::first();
    $this->put(route('admin.imobiliaria.visitas.realizar', $v->id), ['nota' => 4, 'retorno' => 'Gostou da varanda'])->assertSessionHasNoErrors();
    expect($v->refresh()->situacao)->toBe('realizada')->and($v->nota)->toBe(4)->and($v->retorno)->toBe('Gostou da varanda')->and((bool) $v->activity->is_done)->toBeTrue();
});

it('valida a nota de 1 a 5', function (int $nota) {
    ($this->agendar)();
    $this->put(route('admin.imobiliaria.visitas.realizar', Visita::first()->id), ['nota' => $nota])->assertSessionHasErrors('nota');
})->with([0, 6]);

it('cancelar libera o horário e tira do calendário', function () {
    ($this->agendar)();
    $v = Visita::first();
    $atividade = $v->activity_id;
    $this->put(route('admin.imobiliaria.visitas.cancelar', $v->id))->assertSessionHasNoErrors();
    expect($v->refresh()->situacao)->toBe('cancelada')->and(Activity::find($atividade))->toBeNull();
    ($this->agendar)([], novoLead())->assertSessionHasNoErrors();
});

it('não mexe em visita já encerrada', function () {
    ($this->agendar)();
    $v = Visita::first();
    $this->put(route('admin.imobiliaria.visitas.cancelar', $v->id));
    $this->put(route('admin.imobiliaria.visitas.realizar', $v->id), ['nota' => 5])->assertSessionHasErrors('visita');
    expect($v->refresh()->situacao)->toBe('cancelada');
});

it('corretor individual não agenda em lead alheio nem encerra visita alheia', function () {
    ($this->agendar)();
    $this->actingAs(novoCorretor(null, 'individual'), 'user');
    ($this->agendar)()->assertNotFound();
    $this->put(route('admin.imobiliaria.visitas.cancelar', Visita::first()->id))->assertNotFound();
    expect(Visita::first()->situacao)->toBe('agendada');
});

it('a agenda mostra a cada um só o que pode ver', function () {
    ($this->agendar)();
    $ajax = ['X-Requested-With' => 'XMLHttpRequest'];
    $url = route('admin.imobiliaria.visitas.index');
    expect($this->get($url, $ajax)->json('records'))->toHaveCount(1);
    $this->actingAs(novoCorretor(null, 'individual'), 'user');
    expect($this->get($url, $ajax)->json('records'))->toHaveCount(0);
});
