<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Vital\Imobiliaria\Models\Interesse;
use Vital\Imobiliaria\Models\Mensagem;
use Vital\Imobiliaria\Services\Cadastro;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config(['imobiliaria.site_url' => 'https://site.teste', 'imobiliaria.whatsapp' => [
        'canal' => 'evolution', 'url' => 'http://evolution:8080', 'chave' => 'chave-teste', 'segredo' => 'segredo-teste',
        'instancia' => 'vital', 'webhook' => 'http://app/api/imobiliaria/whatsapp',
    ]]);
    Http::preventStrayRequests();
    funil('Venda');
    $this->actingAs(novoCorretor(), 'user');

    $this->evento = fn (array $corpo, string $segredo = 'segredo-teste') => $this->postJson('/api/imobiliaria/whatsapp', array_merge(['instance' => 'vital'], $corpo), ['X-Vital-Segredo' => $segredo]);
    $this->chega = fn (string $texto, array $chave = [], array $dados = []) => ($this->evento)(['event' => 'messages.upsert', 'data' => array_merge([
        'key' => array_merge(['id' => 'M'.uniqid(), 'remoteJid' => '5528999112233@s.whatsapp.net', 'fromMe' => false], $chave),
        'pushName' => 'Ana', 'messageType' => 'conversation', 'message' => ['conversation' => $texto], 'messageTimestamp' => now()->timestamp,
    ], $dados)]);
    $this->conectado = fn ($envio = null, string $estado = 'open') => Http::fake([
        '*/instance/connectionState/vital' => Http::response(['instance' => ['state' => $estado]]),
        '*/message/*' => $envio ?? Http::response(['key' => ['id' => 'ENV1'], 'status' => 'PENDING'], 201),
    ]);
    $this->cliente = fn () => novoLead(['person_id' => novaPessoa(['contact_numbers' => [['value' => '(28) 99911-2233', 'label' => 'work']]])->id]);
});

// Recebimento

it('recusa evento sem o segredo certo e não guarda nada', function () {
    ($this->evento)(['event' => 'messages.upsert', 'data' => []], 'errado')->assertForbidden();
    config(['imobiliaria.whatsapp.segredo' => null]);
    ($this->evento)(['event' => 'messages.upsert', 'data' => []], '')->assertForbidden();
    expect(Mensagem::count())->toBe(0);
});

it('mensagem de número novo vira cliente e atendimento com origem WhatsApp', function () {
    ($this->chega)('Oi, tem casa na praia?')->assertOk();
    $m = Mensagem::sole();
    expect($m->direcao)->toBe('entrada')->and($m->texto)->toBe('Oi, tem casa na praia?')->and($m->telefone)->toBe('5528999112233')
        ->and($m->person->name)->toBe('Ana')->and($m->person->contact_numbers[0]['value'])->toBe('28999112233')
        ->and($m->lead->source->name)->toBe('WhatsApp')->and($m->lead->pipeline->name)->toBe('Venda')->and(etapa($m->lead))->toBe('new');
});

it('reconhece o código do imóvel no texto que o site escreve', function () {
    $i = novoImovel(['codigo' => 'ZX556', 'finalidade' => 'aluguel', 'valor' => 1500, 'user_id' => novoCorretor()->id]);
    ($this->chega)('Olá! Tenho interesse no imóvel código ZX556: Casa em Marbrasa, R$ 1.500.')->assertOk();
    $lead = Mensagem::sole()->lead;
    expect($lead->pipeline->name)->toBe('Locação')->and($lead->user_id)->toBe($i->user_id)->and($lead->title)->toContain('ZX556')
        ->and(Interesse::where('lead_id', $lead->id)->value('imovel_id'))->toBe($i->id);
});

it('encontra o cliente já cadastrado, com ou sem o nono dígito', function (string $cadastro, string $jid) {
    $lead = novoLead(['person_id' => novaPessoa(['contact_numbers' => [['value' => $cadastro, 'label' => 'work']]])->id]);
    $antes = Person::count();
    ($this->chega)('Oi', ['remoteJid' => $jid.'@s.whatsapp.net'])->assertOk();
    expect(Person::count())->toBe($antes)->and(Mensagem::sole()->lead_id)->toBe($lead->id);
})->with([['(28) 99911-2233', '552899112233'], ['28 9911-2233', '5528999112233'], ['+55 28 99911-2233', '5528999112233']]);

it('não inventa nono dígito em telefone fixo nem em número de fora', function () {
    expect(Cadastro::telefone('(28) 3522-1234'))->toBe('2835221234')->and(Cadastro::telefone('351912345678'))->toBe('351912345678');
});

it('usa o telefone alternativo quando o WhatsApp esconde o número', function () {
    ($this->chega)('Oi', ['remoteJid' => '998877@lid', 'remoteJidAlt' => '5528999112233@s.whatsapp.net'])->assertOk();
    expect(Mensagem::sole()->telefone)->toBe('5528999112233');
    ($this->chega)('Oi', ['remoteJid' => '998877@lid'])->assertOk();
    expect(Mensagem::count())->toBe(1);
});

it('a mesma mensagem entregue duas vezes entra uma vez só', function () {
    ($this->chega)('Oi', ['id' => 'IGUAL'])->assertOk();
    ($this->chega)('Oi', ['id' => 'IGUAL'])->assertOk();
    expect(Mensagem::count())->toBe(1)->and(Lead::where('person_id', Mensagem::sole()->person_id)->count())->toBe(1);
});

it('novas mensagens entram no atendimento aberto, e depois de encerrado abrem outro', function () {
    ($this->chega)('Oi');
    ($this->chega)('Ainda está aí?');
    $lead = Mensagem::first()->lead;
    expect(Mensagem::where('lead_id', $lead->id)->count())->toBe(2);
    $lead->update(['lead_pipeline_stage_id' => $lead->pipeline->stages()->where('code', 'lost')->first()->id]);
    ($this->chega)('Voltei');
    expect(Mensagem::latest('id')->first()->lead_id)->not->toBe($lead->id);
});

it('ignora grupo, status, reação e outra instância', function () {
    ($this->chega)('Oi', ['remoteJid' => '1203@g.us'])->assertOk();
    ($this->chega)('Oi', ['remoteJid' => 'status@broadcast'])->assertOk();
    ($this->chega)('', [], ['messageType' => 'reactionMessage', 'message' => ['reactionMessage' => ['text' => '👍']]])->assertOk();
    ($this->evento)(['event' => 'messages.upsert', 'instance' => 'outra', 'data' => ['key' => ['id' => 'X', 'remoteJid' => '5528999112233@s.whatsapp.net', 'fromMe' => false], 'message' => ['conversation' => 'Oi']]])->assertOk();
    ($this->evento)(['event' => 'connection.update', 'data' => ['state' => 'open']])->assertOk();
    expect(Mensagem::count())->toBe(0);
});

it('registra foto com legenda e avisa quando chega áudio', function () {
    ($this->chega)('', [], ['messageType' => 'imageMessage', 'message' => ['imageMessage' => ['caption' => 'É esta casa?']]]);
    ($this->chega)('', [], ['messageType' => 'audioMessage', 'message' => ['audioMessage' => ['seconds' => 9]]]);
    expect(Mensagem::orderBy('id')->pluck('texto', 'tipo')->all())->toBe(['imagem' => 'É esta casa?', 'audio' => null]);
});

it('resposta dada pelo celular aparece no CRM, mas conversa particular não vira cliente', function () {
    ($this->chega)('Oi, mãe', ['fromMe' => true, 'remoteJid' => '5528988887777@s.whatsapp.net'])->assertOk();
    expect(Mensagem::count())->toBe(0);
    ($this->chega)('Oi');
    ($this->chega)('Já te respondo', ['fromMe' => true]);
    expect(Mensagem::latest('id')->first())->direcao->toBe('saida')->texto->toBe('Já te respondo')
        ->and(etapa(Mensagem::first()->lead))->toBe('contato');
});

it('neutraliza chaves do Vue no nome e no texto do atendimento', function () {
    ($this->chega)('{{ 7*7 }}', [], ['pushName' => '{{ constructor }}']);
    $lead = Mensagem::sole()->lead;
    expect($lead->title.$lead->description.$lead->person->name)->not->toContain('{{')->not->toContain('}}');
});

// Envio

it('responde o cliente, guarda a mensagem e avança para em contato', function () {
    ($this->conectado)();
    $lead = ($this->cliente)();
    $this->post(route('admin.imobiliaria.whatsapp.enviar', $lead->id), ['texto' => 'Bom dia!'])->assertRedirect()->assertSessionHasNoErrors();
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/message/sendText/vital') && $r['number'] === '5528999112233' && $r['text'] === 'Bom dia!' && $r->hasHeader('apikey', 'chave-teste'));
    expect(Mensagem::sole())->situacao->toBe('enviada')->externo_id->toBe('ENV1')->direcao->toBe('saida')->user_id->toBe(auth()->guard('user')->id())
        ->and(etapa($lead))->toBe('contato');
});

it('responde no número exato de onde a pessoa escreveu', function () {
    ($this->conectado)();
    ($this->chega)('Hi', ['remoteJid' => '351912345678@s.whatsapp.net']);
    $this->post(route('admin.imobiliaria.whatsapp.enviar', Mensagem::sole()->lead_id), ['texto' => 'Olá']);
    Http::assertSent(fn (Request $r) => ($r->data()['number'] ?? null) === '351912345678');
});

it('desconectado, avisa sem tentar enviar', function () {
    ($this->conectado)(null, 'close');
    $this->post(route('admin.imobiliaria.whatsapp.enviar', ($this->cliente)()->id), ['texto' => 'Oi'])->assertSessionHasErrors('whatsapp');
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/message/'));
    expect(Mensagem::count())->toBe(0);
});

it('marca falha quando o número não tem WhatsApp', function () {
    ($this->conectado)(Http::response(['status' => 400, 'response' => ['message' => [['exists' => false, 'number' => '5528999112233']]]], 400));
    $this->post(route('admin.imobiliaria.whatsapp.enviar', ($this->cliente)()->id), ['texto' => 'Oi'])->assertSessionHasErrors(['whatsapp' => 'Este número não tem WhatsApp.']);
    expect(Mensagem::sole()->situacao)->toBe('falhou');
});

it('sem resposta do servidor, não repete e diz que o envio é incerto', function () {
    ($this->conectado)(fn () => throw new ConnectionException('timeout'));
    $this->post(route('admin.imobiliaria.whatsapp.enviar', ($this->cliente)()->id), ['texto' => 'Oi'])->assertSessionHasErrors('whatsapp');
    expect(Mensagem::sole()->situacao)->toBe('incerta');
    Http::assertSentCount(1);
});

it('exige texto e cliente com telefone', function () {
    ($this->conectado)();
    $this->post(route('admin.imobiliaria.whatsapp.enviar', ($this->cliente)()->id), ['texto' => ' '])->assertSessionHasErrors('texto');
    $sem = novoLead(['person_id' => novaPessoa(['contact_numbers' => []])->id]);
    $this->post(route('admin.imobiliaria.whatsapp.enviar', $sem->id), ['texto' => 'Oi'])->assertSessionHasErrors('whatsapp');
    expect(Mensagem::count())->toBe(0);
});

it('envia o imóvel com foto, preço e link, sem endereço nem proprietário', function () {
    ($this->conectado)();
    $i = novoImovel(['codigo' => 'ZX9', 'titulo' => 'Casa ampla', 'endereco' => 'Rua Secreta 10', 'proprietario_id' => novaPessoa(['name' => 'Dono Oculto'])->id, 'fotos' => ['https://cdn.teste/1.jpg']]);
    $this->post(route('admin.imobiliaria.whatsapp.imovel', ($this->cliente)()->id), ['imovel_id' => $i->id])->assertSessionHasNoErrors();
    Http::assertSent(function (Request $r) {
        $c = $r->data()['caption'] ?? '';

        return str_ends_with($r->url(), '/message/sendMedia/vital') && $r['mediatype'] === 'image' && $r['media'] === 'https://cdn.teste/1.jpg'
            && str_contains($c, 'Casa ampla') && str_contains($c, '400.000,00') && str_contains($c, 'https://site.teste/imovel/ZX9')
            && ! str_contains($c, 'Secreta') && ! str_contains($c, 'Dono');
    });
    expect(Mensagem::sole()->imovel_id)->toBe($i->id);
});

it('imóvel sem foto vai como texto e indisponível não vai', function () {
    ($this->conectado)();
    $rota = route('admin.imobiliaria.whatsapp.imovel', ($this->cliente)()->id);
    $this->post($rota, ['imovel_id' => novoImovel()->id])->assertSessionHasNoErrors();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'sendText'));
    $this->post($rota, ['imovel_id' => novoImovel(['situacao' => 'vendido'])->id])->assertSessionHasErrors('imovel_id');
    expect(Mensagem::count())->toBe(1);
});

it('atualiza entregue e lida, sem voltar atrás', function () {
    ($this->conectado)();
    $this->post(route('admin.imobiliaria.whatsapp.enviar', ($this->cliente)()->id), ['texto' => 'Oi']);
    $muda = fn ($s) => ($this->evento)(['event' => 'messages.update', 'data' => ['keyId' => 'ENV1', 'fromMe' => true, 'status' => $s]])->assertOk();
    $muda('READ');
    $muda('DELIVERY_ACK');
    expect(Mensagem::sole()->situacao)->toBe('lida');
});

it('eco do próprio envio que chega antes não duplica a mensagem', function () {
    $lead = ($this->cliente)();
    ($this->conectado)(function () {
        ($this->chega)('Oi', ['id' => 'ENV1', 'fromMe' => true]);

        return Http::response(['key' => ['id' => 'ENV1']], 201);
    });
    $this->post(route('admin.imobiliaria.whatsapp.enviar', $lead->id), ['texto' => 'Oi'])->assertSessionHasNoErrors();
    expect(Mensagem::sole())->externo_id->toBe('ENV1')->situacao->toBe('enviada')->user_id->not->toBeNull();
});

// Telas e permissões

it('mostra a conversa no atendimento e escapa o que o cliente escreveu', function () {
    ($this->chega)('<img src=x onerror=alert(1)> {{ 1+1 }}');
    $lead = Mensagem::sole()->lead_id;
    $this->get(route('admin.leads.view', $lead))->assertOk()->assertSee('data-conversa', false)->assertDontSee('<img src=x', false);
    $this->get(route('admin.imobiliaria.whatsapp.conversa', $lead))->assertOk()->assertSee('onerror=alert(1)')->assertDontSee('<img src=x', false);
});

it('lista as conversas e marca as que esperam resposta', function () {
    ($this->chega)('Tem alguém?');
    $this->get(route('admin.imobiliaria.whatsapp.index'))->assertOk()->assertSee('Ana')->assertSee('Tem alguém?')->assertSee('Aguardando resposta');
    ($this->chega)('Tenho sim', ['fromMe' => true]);
    $this->get(route('admin.imobiliaria.whatsapp.index'))->assertSee('Tenho sim')->assertDontSee('Aguardando resposta');
});

it('corretor individual só alcança as conversas dos próprios atendimentos', function () {
    ($this->conectado)();
    ($this->chega)('Assunto alheio');
    $id = Mensagem::sole()->lead_id;
    $this->actingAs(novoCorretor(null, 'individual'), 'user');
    $this->get(route('admin.imobiliaria.whatsapp.index'))->assertOk()->assertDontSee('Assunto alheio');
    $this->get(route('admin.imobiliaria.whatsapp.conversa', $id))->assertNotFound();
    $this->post(route('admin.imobiliaria.whatsapp.enviar', $id), ['texto' => 'Oi'])->assertNotFound();
});

it('sem permissão não vê conversa, não envia e não mexe na conexão', function () {
    ($this->chega)('Mensagem reservada');
    $id = Mensagem::sole()->lead_id;
    $this->actingAs(novoCorretor(['leads', 'leads.view']), 'user');
    $this->get(route('admin.leads.view', $id))->assertOk()->assertDontSee('data-conversa', false);
    foreach (['index', 'conexao', 'estado'] as $r) {
        $this->get(route("admin.imobiliaria.whatsapp.$r"))->assertUnauthorized();
    }
    $this->post(route('admin.imobiliaria.whatsapp.enviar', $id), ['texto' => 'Oi'])->assertUnauthorized();
    $this->post(route('admin.imobiliaria.whatsapp.conectar'))->assertUnauthorized();
});

// Conexão

it('conectar cria a instância, aponta o aviso para o CRM com segredo e ignora grupos', function () {
    Http::fake([
        '*/instance/connectionState/vital' => Http::response(['status' => 404], 404),
        '*/instance/create' => Http::response(['instance' => []], 201), '*/webhook/set/vital' => Http::response([], 201), '*/instance/connect/vital' => Http::response(['base64' => 'data:image/png;base64,QQ==']),
    ]);
    $this->post(route('admin.imobiliaria.whatsapp.conectar'))->assertRedirect()->assertSessionHasNoErrors();
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/instance/create') && $r['groupsIgnore'] === true && $r['integration'] === 'WHATSAPP-BAILEYS');
    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/webhook/set/') && $r['webhook']['headers']['X-Vital-Segredo'] === 'segredo-teste' && $r['webhook']['events'] === ['MESSAGES_UPSERT', 'MESSAGES_UPDATE']);
});

it('informa o estado e só entrega o QR enquanto espera a leitura', function (string $estado, ?string $qr) {
    Http::fake(['*/connectionState/*' => Http::response(['instance' => ['state' => $estado]]), '*/instance/connect/*' => Http::response(['base64' => 'data:image/png;base64,QQ=='])]);
    $this->getJson(route('admin.imobiliaria.whatsapp.estado'))->assertOk()->assertExactJson(['estado' => $estado, 'qr' => $qr]);
})->with([['open', null], ['close', null], ['connecting', 'data:image/png;base64,QQ==']]);

it('a tela de conexão abre com o servidor fora do ar e informa o uso da Evolution', function () {
    Http::fake(fn () => throw new ConnectionException('fora'));
    $this->get(route('admin.imobiliaria.whatsapp.conexao'))->assertOk()->assertSee('Evolution API')->assertDontSee('chave-teste');
    $this->getJson(route('admin.imobiliaria.whatsapp.estado'))->assertExactJson(['estado' => 'fora', 'qr' => null]);
});
