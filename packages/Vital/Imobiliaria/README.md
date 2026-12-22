# Do Krayin ao CRM imobiliário

Base: Krayin CRM 2.2.8 (MIT, Laravel 12, MySQL). Lido em devdocs.krayincrm.com/2.2: arquitetura, pacotes, modelos,
repositórios, rotas, ACL, menu, DataGrid, eventos, atributos personalizados, instalação; e os guias do próprio
repositório sobre pacotes, autorização e testes.

Regra da documentação que seguimos: **o núcleo não é alterado**. Tudo fica em `packages/Vital/Imobiliaria`.

## O que serve como está

| Krayin | Uso na imobiliária |
|---|---|
| Oportunidades (leads) e funil | Atendimento de quem quer comprar ou alugar |
| Pessoas | Clientes e proprietários |
| Atividades e calendário | Visitas aparecem aqui |
| Usuários, papéis e visão global/grupo/individual | Corretores e gerência |
| E-mail, etiquetas, automações, importação | Sem mudança |

## O que falta ou não encaixa

| Lacuna | Por quê | Solução |
|---|---|---|
| Produto não é imóvel | Tem SKU, estoque e quantidade; imóvel é único, tem situação, proprietário e exclusividade | Módulo Imóveis |
| Não registra o que o cliente procura | Só há valor e texto | Interesse do lead e imóveis compatíveis |
| Atividade não conhece imóvel | Sem retorno da visita nem conflito de agenda | Visitas, ligadas à atividade |
| Orçamento não é proposta | Tem itens, imposto e frete; aqui há uma oferta por um imóvel, com aceite único e comissão | Propostas |
| Um funil só | Venda e locação têm etapas próprias | Funis Venda e Locação |
| Formulário não sabe qual imóvel gerou o contato | | API para o site |

## Regras de negócio

1. **Imóvel**: situações `disponivel`, `reservado`, `vendido`, `alugado`, `inativo`. Código único. Imóvel com proposta não pode ser excluído.
2. **Privacidade**: endereço e proprietário só aparecem para quem tem a permissão `imoveis.proprietario`, e nunca saem na API.
3. **Compatíveis**: mesma finalidade, disponível, tipo, cidade e quartos conforme o pedido, valor até 10% acima do teto. Bairro desejado e valor dentro do teto aumentam a nota.
4. **Visita**: só para imóvel disponível, no futuro, sem choque na agenda do corretor. Cria atividade no calendário.
5. **Proposta**: só para imóvel disponível. Aceitar reserva o imóvel, recusa as outras abertas e calcula a comissão. Só uma pode ser aceita.
6. **Fechamento**: lead ganho marca o imóvel como vendido ou alugado. Lead perdido libera a reserva.
7. **Funil** só avança sozinho, nunca volta.
8. **Site**: o contato vira pessoa e lead, sem duplicar. Repetição vira anotação no lead aberto.
9. **Corretor com visão individual** só mexe nos próprios leads, visitas e propostas.

## Mudanças fora do pacote

- `composer.json`, `bootstrap/providers.php`, `config/concord.php`: registro do pacote, como manda a documentação.
- `phpunit.xml`: os testes usam o banco `vital_crm_teste`. Sem isso, rodariam no banco do CRM.

## Uso

```bash
docker compose up -d                                   # CRM em http://localhost:8090/admin
docker compose exec app php artisan test               # testes, no banco vital_crm_teste
docker compose exec app php artisan imobiliaria:instalar
docker compose exec app php artisan imobiliaria:marca   # logo, ícone e cores
docker compose exec app php artisan imobiliaria:importar arquivo.json [--desativar-ausentes]
```

O `.env` guarda as senhas do banco e fica fora do Git. `CORS_ALLOWED_ORIGINS` lista os sites que podem usar a API.

## API para o site

- `GET /api/imobiliaria/imoveis`: imóveis disponíveis, no mesmo formato do `imoveis.json` do site.
- `POST /api/imobiliaria/leads`: `nome`, `telefone` e, se houver, `email`, `mensagem`, `codigo`, `finalidade`. O campo escondido `empresa_site` deve ir vazio. Limite: 10 por minuto por IP.

## WhatsApp

Usa a [Evolution API](https://github.com/EvolutionAPI/evolution-api) 2.3.8, no `compose.yaml`, sem porta publicada. Para conectar: WhatsApp, Conexão, Conectar número, e ler o QR code.

- `.env`: `EVOLUTION_KEY`, `EVOLUTION_DB_PASSWORD` e `WHATSAPP_SEGREDO` (use `openssl rand -hex 32`); `IMOBILIARIA_SITE_URL` coloca o link do imóvel nas mensagens.
- Número novo vira cliente e atendimento; o código do imóvel no texto liga o atendimento a ele. Grupos são ignorados.
- Para outro provedor, como a API oficial da Meta, implemente `Whatsapp\Canal` e mude `WHATSAPP_CANAL`. A API oficial só permite texto livre até 24 horas depois da última mensagem do cliente.
- A licença da Evolution pede um aviso de uso visível ao administrador: ele está na tela Conexão.

## Cadastro de imóveis por áudio

1. Ponha `DEEPSEEK_API_KEY` no `.env` e rode `docker compose restart fila`.
2. Em WhatsApp, Conexão, autorize o número de cada corretor. O usuário precisa da permissão de cadastrar imóveis.
3. O corretor manda um áudio de até 2 minutos, ou texto. O CRM responde com um resumo; ele corrige com outra mensagem, responde *sim* ou *cancelar*.

O imóvel entra como disponível, com código `ZAP-n` e fora do site. O que a IA devolve passa por validação, e nada é gravado sem o *sim*. Endereço e proprietário só são guardados para quem tem essa permissão. Áudio e texto vão para a DeepSeek; as conversas de clientes, não.
