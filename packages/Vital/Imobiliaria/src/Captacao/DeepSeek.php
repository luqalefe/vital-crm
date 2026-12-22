<?php

namespace Vital\Imobiliaria\Captacao;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DeepSeek
{
    public function ligado(): bool
    {
        return filled(config('imobiliaria.deepseek.chave'));
    }

    /** Ogg Opus (áudio gravado no WhatsApp) ou WAV, até 120 s e 8 MB. Nulo quando o formato não é aceito. */
    public function transcrever(string $audio): ?string
    {
        $r = $this->cliente(30)->attach('file', $audio, 'audio.ogg')->post('/v1/tools/asr');
        if (in_array($r->status(), [400, 413])) {
            return null;
        }

        return trim((string) $r->throw()->json('text'));
    }

    /** @return array<string, mixed> */
    public function json(string $instrucoes, string $texto): array
    {
        $r = $this->cliente(30)->post('/chat/completions', [
            'model' => config('imobiliaria.deepseek.modelo'), 'max_tokens' => 1500, 'temperature' => 0,
            'thinking' => ['type' => 'disabled'], 'response_format' => ['type' => 'json_object'],
            'messages' => [['role' => 'system', 'content' => $instrucoes], ['role' => 'user', 'content' => $texto]],
        ])->throw();
        $dados = json_decode((string) $r->json('choices.0.message.content'), true);

        // A API às vezes devolve só espaços no modo JSON; a fila tenta de novo.
        return is_array($dados) ? $dados : throw new RuntimeException('DeepSeek não devolveu JSON.');
    }

    private function cliente(int $tempo): PendingRequest
    {
        return Http::baseUrl((string) config('imobiliaria.deepseek.url'))->withToken((string) config('imobiliaria.deepseek.chave'))->acceptJson()->connectTimeout(5)->timeout($tempo);
    }
}
