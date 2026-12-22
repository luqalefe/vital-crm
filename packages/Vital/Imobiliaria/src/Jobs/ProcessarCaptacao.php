<?php

namespace Vital\Imobiliaria\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;
use Vital\Imobiliaria\Captacao\Assistente;
use Vital\Imobiliaria\Models\Corretor;

class ProcessarCaptacao implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public array $backoff = [10, 40];

    public function __construct(private int $corretorId, private string $numero, private string $mensagemId, private string $tipo, private ?string $texto, private int $segundos)
    {
        $this->onConnection(config('imobiliaria.fila'))->onQueue('captacao');
    }

    public function handle(Assistente $assistente): void
    {
        if ($corretor = Corretor::find($this->corretorId)) {
            $assistente->atender($corretor, $this->numero, $this->mensagemId, $this->tipo, $this->texto, $this->segundos);
        }
    }

    public function failed(?Throwable $e): void
    {
        app(Assistente::class)->responder($this->numero, 'Não consegui processar sua mensagem agora. Tente de novo em alguns minutos ou cadastre pelo CRM.');
    }
}
