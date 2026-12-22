<?php

namespace Vital\Imobiliaria\Whatsapp;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Vital\Imobiliaria\Jobs\ProcessarCaptacao;
use Vital\Imobiliaria\Models\Corretor;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Mensagem;
use Vital\Imobiliaria\Services\Cadastro;
use Vital\Imobiliaria\Services\Funil;
use Webkul\Lead\Models\Lead;

class Conversa
{
    private const TIPOS = [
        'conversation' => 'texto', 'imageMessage' => 'imagem', 'audioMessage' => 'audio', 'videoMessage' => 'video', 'documentMessage' => 'documento',
        'stickerMessage' => 'figurinha', 'locationMessage' => 'local', 'contactMessage' => 'contato',
    ];

    /** Não são fala de ninguém. */
    private const IGNORADOS = ['reactionMessage', 'protocolMessage', 'senderKeyDistributionMessage', 'messageContextInfo', 'pollUpdateMessage', 'editedMessage'];

    private const ORDEM = ['enviando', 'incerta', 'enviada', 'entregue', 'lida'];

    public function __construct(private Canal $canal, private Cadastro $cadastro, private Funil $funil) {}

    /** Mensagem que chegou, ou que alguém mandou direto pelo celular. */
    public function registrar(array $dados): void
    {
        $id = (string) data_get($dados, 'key.id');
        $jid = (string) data_get($dados, 'key.remoteJid');
        if (str_ends_with($jid, '@lid')) {
            $jid = (string) data_get($dados, 'key.remoteJidAlt');
        }
        $tipo = (string) data_get($dados, 'messageType');

        if ($id === '' || in_array($tipo, self::IGNORADOS) || ! preg_match('/^(\d{8,15})(:\d+)?@s\.whatsapp\.net$/', $jid, $m)) {
            if (str_ends_with((string) data_get($dados, 'key.remoteJid'), '@lid')) {
                Log::warning('WhatsApp sem telefone: mensagem não registrada', ['id' => $id]);
            }

            return;
        }

        $corretor = Corretor::where('telefone', Cadastro::telefone($m[1]))->first();
        if ($corretor && ! data_get($dados, 'key.fromMe')) {
            // Equipe não vira cliente. A fila responde depois; a Evolution não fica esperando a IA.
            if (Cache::add("captacao:$id", 1, now()->addDay())) {
                ProcessarCaptacao::dispatch($corretor->id, $m[1], $id, self::TIPOS[$tipo] ?? 'outro', $this->texto($dados, $tipo), (int) data_get($dados, "message.$tipo.seconds"));
            }

            return;
        }

        // Duas mensagens seguidas de um número novo não podem abrir dois atendimentos.
        Cache::lock('whatsapp:'.Cadastro::telefone($m[1]), 30)->block(10, fn () => $this->gravar($id, $m[1], $tipo, $dados));
    }

    private function gravar(string $id, string $numero, string $tipo, array $dados): void
    {
        if (Mensagem::where('externo_id', $id)->exists()) {
            return;
        }
        $nossa = (bool) data_get($dados, 'key.fromMe');
        $texto = $this->texto($dados, $tipo);

        try {
            DB::transaction(function () use ($id, $numero, $tipo, $dados, $nossa, $texto) {
                $pessoa = $this->cadastro->achar($numero);
                $lead = $pessoa ? $this->leadAberto($pessoa->id) : null;

                if ($nossa) {
                    // O número também tem conversa particular: só entra quem já é cliente em atendimento.
                    if (! $lead) {
                        return;
                    }
                } elseif (! $lead) {
                    $nome = trim((string) data_get($dados, 'pushName')) ?: Cadastro::telefone($numero);
                    $nome = mb_substr($nome, 0, 120);
                    $imovel = $texto && preg_match('/c[óo]d(?:igo)?\.?\s*:?\s*#?([A-Z0-9-]+)/iu', $texto, $c) ? Imovel::where('codigo', $c[1])->first() : null;
                    $pessoa ??= $this->cadastro->pessoa($nome, $numero, null, $imovel?->user_id);
                    $lead = $this->cadastro->abrirLead($pessoa, $pessoa->name, $texto ?? 'Primeiro contato sem texto.', $imovel, null, 'WhatsApp');
                }

                $hora = (int) data_get($dados, 'messageTimestamp');
                Mensagem::create([
                    'externo_id' => $id, 'person_id' => $pessoa->id, 'lead_id' => $lead->id, 'telefone' => $numero,
                    'direcao' => $nossa ? 'saida' : 'entrada', 'tipo' => self::TIPOS[$tipo] ?? 'outro', 'texto' => $texto,
                    'situacao' => $nossa ? 'enviada' : 'recebida',
                    'enviada_em' => $hora > 0 ? Carbon::createFromTimestamp($hora, config('app.timezone')) : now(),
                ]);
                if ($nossa) {
                    $this->funil->avancar($lead, 'contato');
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            if (! Mensagem::where('externo_id', $id)->exists()) {
                throw $e;
            }
        }
    }

    private function texto(array $dados, string $tipo): ?string
    {
        $texto = data_get($dados, 'message.conversation') ?? data_get($dados, "message.$tipo.caption");

        return is_string($texto) && trim($texto) !== '' ? mb_substr($texto, 0, 10000) : null;
    }

    public function atualizar(array $dados): void
    {
        $nova = ['SERVER_ACK' => 'enviada', 'DELIVERY_ACK' => 'entregue', 'READ' => 'lida', 'PLAYED' => 'lida', 'ERROR' => 'falhou'][$dados['status'] ?? ''] ?? null;
        if (! $nova || empty($dados['keyId'])) {
            return;
        }
        $anteriores = $nova === 'falhou' ? ['enviando', 'incerta', 'enviada'] : array_slice(self::ORDEM, 0, array_search($nova, self::ORDEM));
        Mensagem::where('externo_id', $dados['keyId'])->where('direcao', 'saida')->whereIn('situacao', $anteriores)->update(['situacao' => $nova]);
    }

    /** @throws FalhaNoEnvio */
    public function responder(Lead $lead, string $texto, ?int $userId): void
    {
        $this->enviar($lead, $texto, $userId, null, null);
    }

    /** @throws FalhaNoEnvio */
    public function enviarImovel(Lead $lead, Imovel $i, ?int $userId): void
    {
        $detalhes = array_filter([
            $i->quartos ? "{$i->quartos} quartos" : null, $i->suites ? "{$i->suites} suítes" : null, $i->vagas ? "{$i->vagas} vagas" : null,
            $i->area ? number_format((float) $i->area, 2, ',', '.').' m²' : null,
        ]);
        $site = rtrim((string) config('imobiliaria.site_url'), '/');
        $texto = implode("\n", array_filter([
            "*{$i->titulo}*", $i->tipo.' em '.implode(', ', array_filter([$i->bairro, $i->cidade])), implode(', ', $detalhes),
            $i->precoFormatado(), "Código {$i->codigo}", $site ? "$site/imovel/".rawurlencode($i->codigo) : null,
        ]));
        $this->enviar($lead, $texto, $userId, $i, $i->fotos[0] ?? null);
    }

    private function enviar(Lead $lead, string $texto, ?int $userId, ?Imovel $imovel, ?string $foto): void
    {
        $numero = $this->numero($lead);
        // Desconectada, a Evolution não recusa o envio: segura o pedido até estourar o tempo.
        if ($this->canal->estado() !== 'open') {
            throw new FalhaNoEnvio('O WhatsApp está desconectado. Peça a um administrador para conectar.');
        }
        $m = Mensagem::create([
            'person_id' => $lead->person_id, 'lead_id' => $lead->id, 'user_id' => $userId, 'imovel_id' => $imovel?->id, 'telefone' => $numero,
            'direcao' => 'saida', 'tipo' => $foto ? 'imagem' : 'texto', 'texto' => $texto, 'situacao' => 'enviando', 'enviada_em' => now(),
        ]);

        try {
            $id = $foto ? $this->canal->enviarImagem($numero, $foto, $texto) : $this->canal->enviarTexto($numero, $texto);
        } catch (FalhaNoEnvio $e) {
            $m->update(['situacao' => $e->incerta ? 'incerta' : 'falhou']);
            throw $e;
        }

        Cache::lock('whatsapp:'.Cadastro::telefone($numero), 30)->block(10, function () use ($m, $id) {
            DB::transaction(function () use ($m, $id) {
                // O aviso do nosso próprio envio pode ter chegado antes da resposta.
                Mensagem::where('externo_id', $id)->whereKeyNot($m->id)->delete();
                $m->update(['externo_id' => $id, 'situacao' => 'enviada']);
            });
        });
        $this->funil->avancar($lead, 'contato');
    }

    /** De onde a pessoa escreveu; se nunca escreveu, o telefone do cadastro. */
    private function numero(Lead $lead): string
    {
        if ($n = Mensagem::where('person_id', $lead->person_id)->where('direcao', 'entrada')->latest('id')->value('telefone')) {
            return $n;
        }
        $n = Cadastro::telefone($lead->person?->contact_numbers[0]['value'] ?? null);
        if (strlen($n) < 10) {
            throw new FalhaNoEnvio('Este cliente não tem telefone com DDD no cadastro.');
        }

        return strlen($n) <= 11 ? "55$n" : $n;
    }

    private function leadAberto(int $pessoaId): ?Lead
    {
        return Lead::where('person_id', $pessoaId)->whereHas('stage', fn ($q) => $q->whereNotIn('code', ['won', 'lost']))->latest('id')->first();
    }
}
