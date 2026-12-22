<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Vital\Imobiliaria\Jobs\ProcessarCaptacao;
use Vital\Imobiliaria\Models\Captacao;
use Vital\Imobiliaria\Models\Corretor;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Mensagem;
use Webkul\Contact\Models\Person;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config(['imobiliaria.fila' => 'sync', 'imobiliaria.deepseek' => ['chave' => 'ds-teste', 'url' => 'https://api.deepseek.com', 'modelo' => 'deepseek-flash'],
        'imobiliaria.whatsapp' => ['canal' => 'evolution', 'url' => 'http://evolution:8080', 'chave' => 'k', 'segredo' => 's', 'instancia' => 'vital', 'webhook' => 'http://app/x']]);
    Http::preventStrayRequests();
    funil('Venda');

    $this->corretor = fn (?array $permissoes = null) => Corretor::create(['user_id' => novoCorretor($permissoes)->id, 'telefone' => '28999112233'])->user;
    $this->manda = fn (?string $texto, array $dados = []) => $this->postJson('/api/imobiliaria/whatsapp', ['event' => 'messages.upsert', 'instance' => 'vital', 'data' => array_merge([
        'key' => ['id' => 'C'.uniqid(), 'remoteJid' => '552899112233@s.whatsapp.net', 'fromMe' => false], 'pushName' => 'Corretor', 'messageTimestamp' => now()->timestamp,
        'messageType' => $texto === null ? 'audioMessage' : 'conversation', 'message' => $texto === null ? ['audioMessage' => ['seconds' => 40]] : ['conversation' => $texto],
    ], $dados)], ['X-Vital-Segredo' => 's']);
    // Cada item é o que a DeepSeek devolve em uma chamada.
    $this->ia = function (array ...$respostas) {
        $chat = Http::sequence();
        foreach ($respostas as $r) {
            $chat->push(['choices' => [['message' => ['content' => json_encode($r)]]]]);
        }
        Http::fake([
            '*/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']]),
            '*/chat/getBase64FromMediaMessage/*' => Http::response(['base64' => base64_encode('OggS-audio'), 'mimetype' => 'audio/ogg'], 201),
            '*/message/sendText/*' => Http::response(['key' => ['id' => 'R'.uniqid()]], 201),
            'api.deepseek.com/v1/tools/asr' => Http::response(['text' => 'casa de três quartos no Marbrasa', 'duration_ms' => 40000]),
            'api.deepseek.com/chat/completions' => $chat,
        ]);
    };
    $this->respostas = fn () => collect(Http::recorded(fn (Request $r) => str_contains($r->url(), '/message/sendText/')))->map(fn ($p) => $p[0]['text'])->values();
    $this->casa = ['finalidade' => 'venda', 'tipo' => 'Casa', 'cidade' => 'Cachoeiro de Itapemirim', 'bairro' => 'Marbrasa', 'quartos' => 3, 'valor' => 450000];
});

it('áudio do corretor é transcrito e vira resumo para conferir, sem cadastrar ainda', function () {
    ($this->corretor)();
    ($this->ia)($this->casa);
    ($this->manda)(null)->assertOk();
    Http::assertSent(fn (Request $r) => $r->url() === 'https://api.deepseek.com/v1/tools/asr' && $r->hasHeader('Authorization', 'Bearer ds-teste') && $r->isMultipart());
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/chat/completions') && $r['model'] === 'deepseek-flash' && $r['response_format'] === ['type' => 'json_object']
        && $r['thinking'] === ['type' => 'disabled'] && str_contains(json_encode($r['messages'], JSON_UNESCAPED_UNICODE), 'três quartos no Marbrasa'));
    expect(($this->respostas)()->sole())->toContain('Casa')->toContain('Marbrasa')->toContain('450.000,00')->toContain('sim')
        ->and(Imovel::where('bairro', 'Marbrasa')->where('valor', 450000)->exists())->toBeFalse()
        ->and(Captacao::sole()->situacao)->toBe('aberta');
});

it('só cadastra depois do sim: disponível, no nome do corretor e fora do site', function (string $sim) {
    $u = ($this->corretor)();
    ($this->ia)($this->casa);
    ($this->manda)(null);
    ($this->manda)($sim)->assertOk();
    $i = Captacao::sole()->imovel;
    expect($i)->situacao->toBe('disponivel')->publicado->toBeFalse()->user_id->toBe($u->id)->quartos->toBe(3)->codigo->toStartWith('ZAP-')
        ->and($i->titulo)->toContain('Casa')->and(($this->respostas)()->last())->toContain($i->codigo);
    ($this->manda)('sim');
    expect(Imovel::where('user_id', $u->id)->count())->toBe(1);
})->with(['sim', 'Sim!', 'pode cadastrar', 'CONFIRMO']);

it('outra mensagem corrige só o que foi dito', function () {
    ($this->corretor)();
    ($this->ia)($this->casa, ['quartos' => 4, 'valor' => null]);
    ($this->manda)(null);
    ($this->manda)('não, são quatro quartos');
    expect(Captacao::sole()->dados)->quartos->toBe(4)->valor->toEqual(450000)->bairro->toBe('Marbrasa');
});

it('pede o que falta e não aceita o sim antes disso', function () {
    ($this->corretor)();
    ($this->ia)(['tipo' => 'Casa', 'bairro' => 'Centro']);
    ($this->manda)(null);
    ($this->manda)('sim');
    expect(($this->respostas)()->last())->toContain('Falta')->toContain('cidade')->toContain('venda ou aluguel')->and(Captacao::sole()->imovel_id)->toBeNull();
});

it('cancelar descarta e o próximo áudio começa do zero', function () {
    ($this->corretor)();
    ($this->ia)($this->casa, ['tipo' => 'Lote']);
    ($this->manda)(null);
    ($this->manda)('cancelar');
    ($this->manda)(null);
    expect(Captacao::orderBy('id')->pluck('situacao')->all())->toBe(['cancelada', 'aberta'])
        ->and(Captacao::latest('id')->first()->dados)->toBe(['tipo' => 'Lote']);
});

it('descarta valores absurdos ou fora da lista vindos da IA', function () {
    ($this->corretor)();
    ($this->ia)(array_merge($this->casa, ['tipo' => 'Castelo', 'quartos' => -2, 'valor' => 'muito', 'situacao' => 'vendido', 'publicado' => true, 'descricao' => '{{ 7*7 }}']));
    ($this->manda)(null);
    expect(Captacao::sole()->dados)->not->toHaveKeys(['tipo', 'quartos', 'valor', 'situacao', 'publicado'])
        ->and(Captacao::sole()->dados['descricao'])->not->toContain('{{');
});

it('guarda endereço e proprietário só de quem tem essa permissão', function (?array $permissoes, bool $guarda) {
    ($this->corretor)($permissoes);
    ($this->ia)(array_merge($this->casa, ['endereco' => 'Rua A, 10', 'proprietario_nome' => 'Seu Zé Dono', 'proprietario_telefone' => '28 98888-1234']));
    ($this->manda)(null);
    ($this->manda)('sim');
    $i = Captacao::sole()->imovel;
    expect($i->endereco)->toBe($guarda ? 'Rua A, 10' : null)->and($i->proprietario?->name)->toBe($guarda ? 'Seu Zé Dono' : null)
        ->and(Person::where('name', 'Seu Zé Dono')->exists())->toBe($guarda);
})->with([[null, true], [['imoveis', 'imoveis.create'], false]]);

it('número não cadastrado continua sendo cliente e nunca aciona a IA', function () {
    ($this->ia)();
    ($this->manda)(null)->assertOk();
    expect(Captacao::count())->toBe(0)->and(Mensagem::count())->toBe(1);
    Http::assertNothingSent();
});

it('corretor desativado ou sem permissão de cadastrar não cadastra', function (string $caso) {
    $u = ($this->corretor)($caso === 'permissao' ? ['leads'] : null);
    if ($caso === 'desativado') {
        $u->update(['status' => 0]);
    }
    ($this->ia)($this->casa);
    ($this->manda)(null)->assertOk();
    expect(Captacao::count())->toBe(0)->and(Mensagem::count())->toBe(0);
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'deepseek'));
})->with(['permissao', 'desativado']);

it('avisa que o áudio passa de dois minutos sem gastar com a IA', function () {
    ($this->corretor)();
    ($this->ia)();
    ($this->manda)(null, ['message' => ['audioMessage' => ['seconds' => 121]]])->assertOk();
    expect(($this->respostas)()->sole())->toContain('2 minutos');
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'deepseek'));
});

it('orienta quem manda foto ou algo sem dados de imóvel', function () {
    ($this->corretor)();
    ($this->ia)([]);
    ($this->manda)(null, ['messageType' => 'imageMessage', 'message' => ['imageMessage' => []]]);
    ($this->manda)('bom dia');
    expect(($this->respostas)()[0])->toContain('foto')->and(($this->respostas)()[1])->toContain('áudio')->and(Captacao::count())->toBe(0);
});

it('responde ao WhatsApp na hora, deixa o trabalho na fila e não repete aviso duplicado', function () {
    ($this->corretor)();
    Queue::fake();
    $chave = ['key' => ['id' => 'IGUAL', 'remoteJid' => '5528999112233@s.whatsapp.net', 'fromMe' => false]];
    ($this->manda)(null, $chave)->assertOk();
    ($this->manda)(null, $chave)->assertOk();
    Queue::assertPushedTimes(ProcessarCaptacao::class, 1);
});

it('falha da IA avisa o corretor e não perde o rascunho', function () {
    ($this->corretor)();
    ($this->ia)($this->casa);
    ($this->manda)(null);
    (new ProcessarCaptacao(Corretor::sole()->id, '5528999112233', 'X', 'texto', 'mais um quarto', 0))->failed(null);
    expect(($this->respostas)()->last())->toContain('Não consegui')->and(Captacao::sole()->dados['quartos'])->toBe(3);
});

it('sem chave da DeepSeek, diz que ainda não está ligado', function () {
    config(['imobiliaria.deepseek.chave' => null]);
    ($this->corretor)();
    ($this->ia)();
    ($this->manda)(null)->assertOk();
    expect(($this->respostas)()->sole())->toContain('não foi ligado');
});

it('administrador autoriza e remove o número de um corretor', function () {
    $this->actingAs(novoCorretor(), 'user');
    $u = novoCorretor();
    $this->post(route('admin.imobiliaria.whatsapp.corretores.store'), ['user_id' => $u->id, 'telefone' => '(28) 9911-2233'])->assertSessionHasNoErrors();
    $c = Corretor::sole();
    expect($c->telefone)->toBe('28999112233');
    $this->post(route('admin.imobiliaria.whatsapp.corretores.store'), ['user_id' => novoCorretor()->id, 'telefone' => '28999112233'])->assertSessionHasErrors('telefone');
    $this->get(route('admin.imobiliaria.whatsapp.conexao'))->assertOk()->assertSee($u->name)->assertSee('DeepSeek');
    $this->delete(route('admin.imobiliaria.whatsapp.corretores.delete', $c->id))->assertRedirect();
    expect(Corretor::count())->toBe(0);
    $this->actingAs(novoCorretor(['whatsapp']), 'user');
    $this->post(route('admin.imobiliaria.whatsapp.corretores.store'), ['user_id' => $u->id, 'telefone' => '28999112233'])->assertUnauthorized();
});

it('usa a grafia do catálogo quando a transcrição só muda letras de mesmo som', function (string $ouvido, string $esperado) {
    ($this->corretor)();
    novoImovel(['bairro' => 'Marbrasa', 'cidade' => 'Marataízes']);
    novoImovel(['bairro' => 'Vila Rica', 'cidade' => 'Marataízes']);
    ($this->ia)(['tipo' => 'Casa', 'bairro' => $ouvido, 'cidade' => 'Marataizes']);
    ($this->manda)(null);
    expect(Captacao::sole()->dados)->bairro->toBe($esperado)->cidade->toBe('Marataízes');
})->with([['Marbraza', 'Marbrasa'], ['marbrassa', 'Marbrasa'], ['Vila Rita', 'Vila Rita']]);

it('não guarda telefone de proprietário com dígitos a mais ou a menos e pede de novo', function (string $fone, bool $vale) {
    ($this->corretor)();
    ($this->ia)($this->casa + ['proprietario_nome' => 'José', 'proprietario_telefone' => $fone]);
    ($this->manda)(null);
    expect(array_key_exists('proprietario_telefone', Captacao::sole()->dados))->toBe($vale);
    $vale || expect(($this->respostas)()->last())->toContain('Telefone do proprietário: não entendi');
})->with([['289999001234', false], ['99900', false], ['28999001234', true], ['(28) 3522-1234', true]]);
