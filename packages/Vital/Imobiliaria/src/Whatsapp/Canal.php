<?php

namespace Vital\Imobiliaria\Whatsapp;

/** O que o CRM precisa de um provedor de WhatsApp. Trocar de provedor é escrever outra classe destas. */
interface Canal
{
    /** @return string id da mensagem no provedor. @throws FalhaNoEnvio */
    public function enviarTexto(string $numero, string $texto): string;

    /** @return string id da mensagem no provedor. @throws FalhaNoEnvio */
    public function enviarImagem(string $numero, string $url, string $legenda): string;

    /** Conteúdo do áudio de uma mensagem recebida. */
    public function baixarAudio(string $mensagemId): string;

    /** open, connecting, close, ausente ou fora (servidor não responde). */
    public function estado(): string;

    /** Imagem do QR em data URI, quando houver um esperando leitura. */
    public function qr(): ?string;

    public function conectar(): void;

    public function desconectar(): void;
}
