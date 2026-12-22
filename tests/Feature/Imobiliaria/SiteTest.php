<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Vital\Imobiliaria\Models\Interesse;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;

uses(DatabaseTransactions::class);

beforeEach(function () {
    funil('Venda');
    $this->contato = fn (array $d = []) => $this->postJson('/api/imobiliaria/leads', array_merge(
        ['nome' => 'Maria Site', 'telefone' => '(28) 99911-2233', 'mensagem' => 'Quero visitar'], $d));
});

it('transforma o contato em pessoa e lead no funil certo', function (string $finalidade, string $funil) {
    $i = novoImovel(['finalidade' => $finalidade, 'valor' => 350000, 'user_id' => $c = novoCorretor()->id]);
    ($this->contato)(['codigo' => $i->codigo])->assertCreated();
    $lead = Lead::latest('id')->first();
    expect($lead->pipeline->name)->toBe($funil)->and($lead->stage->code)->toBe('new')->and($lead->source->name)->toBe('Site')
        ->and($lead->user_id)->toBe($c)->and((float) $lead->lead_value)->toBe(350000.0)->and($lead->person->name)->toBe('Maria Site')
        ->and($lead->title)->toContain($i->codigo)->and($lead->description)->toContain('Quero visitar');
})->with([['venda', 'Venda'], ['aluguel', 'Locação']]);

it('já preenche o interesse com base no imóvel', function () {
    $i = novoImovel(['tipo' => 'Apartamento', 'cidade' => 'Marataízes', 'quartos' => 2]);
    ($this->contato)(['codigo' => $i->codigo]);
    $int = Interesse::where('lead_id', Lead::latest('id')->first()->id)->first();
    expect($int->tipos)->toBe(['Apartamento'])->and($int->cidades)->toBe(['Marataízes'])->and($int->finalidade)->toBe('venda');
});

it('aceita contato sem imóvel e ignora código que não existe', function () {
    ($this->contato)()->assertCreated();
    ($this->contato)(['telefone' => '28999110000', 'codigo' => 'NAO-EXISTE'])->assertCreated();
    expect(Person::where('name', 'Maria Site')->count())->toBe(2);
});

it('reconhece a mesma pessoa pelo telefone, em qualquer formato', function () {
    ($this->contato)();
    ($this->contato)(['telefone' => '+55 28 99911-2233', 'codigo' => novoImovel()->codigo]);
    expect(Person::where('name', 'Maria Site')->count())->toBe(1)->and(Lead::count())->toBeGreaterThanOrEqual(2);
});

it('repetição do mesmo imóvel vira anotação, não outro lead', function () {
    $codigo = novoImovel()->codigo;
    ($this->contato)(['codigo' => $codigo]);
    $antes = Lead::count();
    ($this->contato)(['codigo' => $codigo, 'mensagem' => 'Ainda tem?'])->assertCreated();
    expect(Lead::count())->toBe($antes)->and(Lead::latest('id')->first()->activities()->where('type', 'note')->pluck('comment')->implode(' '))->toContain('Ainda tem?');
});

it('recusa contato incompleto', function (array $d, string $campo) {
    ($this->contato)($d)->assertStatus(422)->assertJsonValidationErrors($campo);
})->with([[['nome' => ''], 'nome'], [['telefone' => '123'], 'telefone'], [['email' => 'x'], 'email'], [['mensagem' => str_repeat('a', 2001)], 'mensagem']]);

it('engana robô sem gravar nada', function () {
    $antes = Lead::count();
    ($this->contato)(['empresa_site' => 'http://spam'])->assertCreated();
    expect(Lead::count())->toBe($antes);
});

it('limita envios repetidos', function () {
    foreach (range(1, 10) as $n) {
        ($this->contato)(['telefone' => '2899900'.str_pad($n, 4, '0', STR_PAD_LEFT)])->assertCreated();
    }
    ($this->contato)()->assertStatus(429);
});

it('não devolve dado interno', function () {
    expect(array_keys(($this->contato)()->json()))->toBe(['mensagem']);
});

it('publica só imóvel disponível e marcado para o site, sem dado sigiloso', function () {
    novoImovel(['codigo' => 'PUBLICO', 'endereco' => 'Rua Secreta, 10', 'proprietario_id' => novaPessoa()->id, 'comissao' => 5]);
    novoImovel(['codigo' => 'OCULTO', 'publicado' => false]);
    novoImovel(['codigo' => 'VENDIDO', 'situacao' => 'vendido']);
    $r = $this->getJson('/api/imobiliaria/imoveis')->assertOk();
    $i = collect($r->json())->firstWhere('codigo', 'PUBLICO');
    expect(collect($r->json())->pluck('codigo'))->toContain('PUBLICO')->not->toContain('OCULTO', 'VENDIDO')
        ->and(array_keys($i))->toBe(['codigo', 'finalidade', 'tipo', 'titulo', 'valor', 'condominio', 'cidade', 'bairro', 'quartos', 'suites', 'banheiros', 'vagas', 'area', 'destaque', 'fotos'])
        ->and($r->content())->not->toContain('Rua Secreta');
});

it('só libera a API para sites autorizados', function () {
    config(['cors.allowed_origins' => ['https://site.test']]);
    $this->getJson('/api/imobiliaria/imoveis', ['Origin' => 'https://site.test'])->assertHeader('Access-Control-Allow-Origin', 'https://site.test');
    expect($this->getJson('/api/imobiliaria/imoveis', ['Origin' => 'https://outro.test'])->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://outro.test');
});

it('neutraliza chaves do Vue no texto vindo do site', function () {
    ($this->contato)(['nome' => 'Ana {{ constructor }}', 'mensagem' => '{{ 7*7 }}'])->assertCreated();
    $lead = Lead::latest('id')->first();
    expect($lead->title.$lead->description.$lead->person->name)->not->toContain('{{')->not->toContain('}}');
});
