<?php

namespace Vital\Imobiliaria\Whatsapp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Evolution API 2.3: número comum, pareado por QR code. */
class Evolution implements Canal
{
    public function enviarTexto(string $numero, string $texto): string
    {
        return $this->enviar('sendText', ['number' => $numero, 'text' => $texto]);
    }

    public function enviarImagem(string $numero, string $url, string $legenda): string
    {
        return $this->enviar('sendMedia', ['number' => $numero, 'mediatype' => 'image', 'media' => $url, 'caption' => $legenda]);
    }

    public function baixarAudio(string $mensagemId): string
    {
        $r = $this->cliente(20)->post($this->rota('chat/getBase64FromMediaMessage'), ['message' => ['key' => ['id' => $mensagemId]], 'convertToMp4' => false])->throw();
        $bytes = base64_decode((string) $r->json('base64'), true);

        return $bytes ?: throw new RuntimeException('A Evolution não devolveu o áudio.');
    }

    public function estado(): string
    {
        try {
            $r = $this->cliente(5)->get($this->rota('instance/connectionState'));
        } catch (ConnectionException) {
            return 'fora';
        }

        return $r->status() === 404 ? 'ausente' : ($r->successful() ? (string) ($r->json('instance.state') ?? 'close') : 'fora');
    }

    public function qr(): ?string
    {
        try {
            $qr = $this->cliente(15)->get($this->rota('instance/connect'))->json('base64');
        } catch (ConnectionException) {
            return null;
        }

        return is_string($qr) && str_starts_with($qr, 'data:image/') ? $qr : null;
    }

    public function conectar(): void
    {
        if (! config('imobiliaria.whatsapp.segredo')) {
            throw new RuntimeException('Defina WHATSAPP_SEGREDO no .env antes de conectar.');
        }

        if ($this->estado() === 'ausente') {
            $this->cliente(30)->post('/instance/create', [
                'instanceName' => $this->instancia(), 'integration' => 'WHATSAPP-BAILEYS', 'qrcode' => true,
                'groupsIgnore' => true, 'rejectCall' => false, 'alwaysOnline' => false, 'readMessages' => false, 'readStatus' => false, 'syncFullHistory' => false,
            ])->throw();
        }

        $this->cliente(15)->post($this->rota('webhook/set'), ['webhook' => [
            'enabled' => true, 'url' => config('imobiliaria.whatsapp.webhook'), 'headers' => ['X-Vital-Segredo' => config('imobiliaria.whatsapp.segredo')],
            'byEvents' => false, 'base64' => false, 'events' => ['MESSAGES_UPSERT', 'MESSAGES_UPDATE'],
        ]])->throw();
        $this->cliente(15)->get($this->rota('instance/connect'))->throw();
    }

    public function desconectar(): void
    {
        $this->cliente(15)->delete($this->rota('instance/logout'))->throw();
    }

    private function enviar(string $acao, array $corpo): string
    {
        try {
            $r = $this->cliente(40)->post($this->rota("message/$acao"), $corpo);
        } catch (ConnectionException) {
            // Pode ter saído. Repetir mandaria duas vezes.
            throw new FalhaNoEnvio('Não deu para confirmar o envio. Confira no celular antes de mandar de novo.', true);
        }

        if ($r->json('response.message.0.exists') === false) {
            throw new FalhaNoEnvio('Este número não tem WhatsApp.');
        }
        $id = $r->json('key.id');
        if ($r->failed() || ! is_string($id) || $id === '') {
            Log::warning('Evolution recusou o envio', ['status' => $r->status()]);
            throw new FalhaNoEnvio('O WhatsApp não aceitou a mensagem. Tente de novo em instantes.', ! $r->clientError());
        }

        return $id;
    }

    private function instancia(): string
    {
        return (string) config('imobiliaria.whatsapp.instancia');
    }

    private function rota(string $caminho): string
    {
        return "/$caminho/".rawurlencode($this->instancia());
    }

    private function cliente(int $tempo): PendingRequest
    {
        return Http::baseUrl((string) config('imobiliaria.whatsapp.url'))->withHeaders(['apikey' => (string) config('imobiliaria.whatsapp.chave')])
            ->acceptJson()->connectTimeout(3)->timeout($tempo);
    }
}
