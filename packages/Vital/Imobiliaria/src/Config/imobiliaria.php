<?php

return [
    // Endereço do site, para o link do imóvel enviado ao cliente. Vazio: vai sem link.
    'site_url' => env('IMOBILIARIA_SITE_URL'),

    'whatsapp' => [
        // Troque o canal para mudar de provedor. Cada canal implementa Whatsapp\Canal.
        'canal' => env('WHATSAPP_CANAL', 'evolution'),
        'url' => env('EVOLUTION_URL', 'http://evolution:8080'),
        'chave' => env('EVOLUTION_KEY'),
        'instancia' => env('WHATSAPP_INSTANCIA', 'vital'),
        // A Evolution repete este segredo em todo aviso. Sem ele, nenhum aviso é aceito.
        'segredo' => env('WHATSAPP_SEGREDO'),
        'webhook' => env('WHATSAPP_WEBHOOK_URL', 'http://app/api/imobiliaria/whatsapp'),
    ],
];
