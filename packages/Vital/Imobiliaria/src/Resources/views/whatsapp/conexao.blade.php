@include('imobiliaria::estilo')
@php($bolsa = session('errors')?->getBag('default'))
<x-admin::layouts>
    <x-slot:title>Conexão do WhatsApp</x-slot>
    <div v-pre data-imobiliaria class="imo imo-pilha">
        <div class="imo-caixa imo-topo"><div><a class="text-brandColor" href="{{ route('admin.imobiliaria.whatsapp.index') }}">WhatsApp</a><h1>Conexão</h1></div></div>
        <div class="imo-caixa">
            @foreach ($bolsa?->all() ?? [] as $e)<p class="imo-erro" role="alert">{{ $e }}</p>@endforeach
            <h2 data-estado role="status">Verificando…</h2>
            <div data-quando="connecting" hidden>
                <p>No celular, abra o WhatsApp, toque em Aparelhos conectados, depois em Conectar aparelho, e aponte para o código.</p>
                <img data-qr alt="QR code para conectar o WhatsApp" width="280" height="280" style="margin:16px 0;background:#fff" hidden>
            </div>
            <form data-quando="close ausente" hidden method="POST" action="{{ route('admin.imobiliaria.whatsapp.conectar') }}">@csrf
                <p style="margin-bottom:12px">Prefira um número só para a imobiliária. Esta conexão não é oficial, e o WhatsApp pode bloquear números que disparam mensagens em massa.</p>
                <button class="primary-button">Conectar número</button>
            </form>
            <form data-quando="open" hidden method="POST" action="{{ route('admin.imobiliaria.whatsapp.desconectar') }}">@csrf<button class="secondary-button">Desconectar</button></form>
        </div>
        <p class="imo-suave">Este sistema usa a <a class="text-brandColor" href="https://github.com/EvolutionAPI/evolution-api" target="_blank" rel="noreferrer">Evolution API</a> para falar com o WhatsApp.</p>
    </div>
    @pushOnce('scripts')
        <script>
            window.addEventListener('load', () => {
                const nomes = { open: 'Conectado', connecting: 'Aguardando leitura do código', close: 'Desconectado', ausente: 'Nenhum número conectado', fora: 'O servidor do WhatsApp não está respondendo' };
                const ver = async () => {
                    try {
                        const r = await fetch(@json(route('admin.imobiliaria.whatsapp.estado')), { headers: { Accept: 'application/json' } });
                        if (! r.ok) return;
                        const { estado, qr } = await r.json();
                        document.querySelector('[data-estado]').textContent = nomes[estado] ?? estado;
                        document.querySelectorAll('[data-quando]').forEach((e) => { e.hidden = ! e.dataset.quando.split(' ').includes(estado); });
                        const img = document.querySelector('[data-qr]');
                        img.hidden = ! qr;
                        if (qr) img.src = qr;
                    } finally { setTimeout(ver, 5000); }
                };
                setTimeout(ver, 0);
            });
        </script>
    @endPushOnce
</x-admin::layouts>
