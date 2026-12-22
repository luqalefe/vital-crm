<?php

$r = 'admin.imobiliaria.';

return [
    ['key' => 'imoveis', 'name' => 'Imóveis', 'route' => $r.'imoveis.index', 'sort' => 2],
    ['key' => 'imoveis.view', 'name' => 'Ver', 'route' => $r.'imoveis.view', 'sort' => 1],
    ['key' => 'imoveis.create', 'name' => 'Cadastrar', 'route' => [$r.'imoveis.create', $r.'imoveis.store'], 'sort' => 2],
    ['key' => 'imoveis.edit', 'name' => 'Editar', 'route' => [$r.'imoveis.edit', $r.'imoveis.update'], 'sort' => 3],
    ['key' => 'imoveis.delete', 'name' => 'Excluir', 'route' => $r.'imoveis.delete', 'sort' => 4],
    // Não protege uma rota: libera endereço e proprietário nas telas.
    ['key' => 'imoveis.proprietario', 'name' => 'Ver endereço e proprietário', 'route' => $r.'imoveis.proprietario', 'sort' => 5],
    ['key' => 'leads.interesse', 'name' => 'Definir o que o cliente procura', 'route' => $r.'interesses.update', 'sort' => 5],
    ['key' => 'visitas', 'name' => 'Visitas', 'route' => $r.'visitas.index', 'sort' => 2],
    ['key' => 'visitas.create', 'name' => 'Agendar', 'route' => $r.'visitas.store', 'sort' => 1],
    ['key' => 'visitas.edit', 'name' => 'Encerrar e cancelar', 'route' => [$r.'visitas.realizar', $r.'visitas.cancelar'], 'sort' => 2],
    ['key' => 'propostas', 'name' => 'Propostas', 'route' => $r.'propostas.index', 'sort' => 3],
    ['key' => 'propostas.create', 'name' => 'Registrar', 'route' => $r.'propostas.store', 'sort' => 1],
    ['key' => 'propostas.edit', 'name' => 'Aceitar e recusar', 'route' => [$r.'propostas.aceitar', $r.'propostas.recusar'], 'sort' => 2],
    ['key' => 'whatsapp', 'name' => 'WhatsApp', 'route' => [$r.'whatsapp.index', $r.'whatsapp.conversa'], 'sort' => 2],
    ['key' => 'whatsapp.enviar', 'name' => 'Responder clientes', 'route' => [$r.'whatsapp.enviar', $r.'whatsapp.imovel'], 'sort' => 1],
    ['key' => 'whatsapp.conexao', 'name' => 'Conectar e desconectar o número', 'route' => [$r.'whatsapp.conexao', $r.'whatsapp.estado', $r.'whatsapp.conectar', $r.'whatsapp.desconectar', $r.'whatsapp.corretores.store', $r.'whatsapp.corretores.delete'], 'sort' => 2],
];
