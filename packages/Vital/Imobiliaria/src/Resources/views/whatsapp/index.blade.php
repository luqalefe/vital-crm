@include('imobiliaria::estilo')
<x-admin::layouts>
    <x-slot:title>WhatsApp</x-slot>
    <div v-pre data-imobiliaria class="imo imo-pilha">
        <div class="imo-caixa imo-topo">
            <h1>WhatsApp</h1>
            @if (bouncer()->hasPermission('whatsapp.conexao'))<a class="secondary-button" href="{{ route('admin.imobiliaria.whatsapp.conexao') }}">Conexão</a>@endif
        </div>
        <div class="imo-caixa">
            @forelse ($conversas as $c)
                <div class="imo-linha">
                    <div class="imo-cresce">
                        @if ($c->lead)<a class="text-brandColor" href="{{ route('admin.leads.view', $c->lead_id) }}">{{ $c->person->name }}</a>@else<strong>{{ $c->person->name }}</strong>@endif
                        <p class="imo-suave">{{ $c->texto ? Str::limit($c->texto, 120) : ($c::TIPOS[$c->tipo] ?? 'Mensagem') }}</p>
                    </div>
                    @if ($c->direcao === 'entrada')<span class="imo-selo imo-espera">Aguardando resposta</span>@endif
                    <span class="imo-suave">{{ $c->enviada_em->format('d/m H:i') }}</span>
                </div>
            @empty
                <p class="imo-suave">Nenhuma conversa ainda. Quando alguém escrever para o número conectado, aparece aqui.</p>
            @endforelse
            {{ $conversas->links() }}
        </div>
    </div>
</x-admin::layouts>
