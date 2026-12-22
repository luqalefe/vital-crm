@include('imobiliaria::estilo')
@php
    $pode = fn ($p) => bouncer()->hasPermission($p);
    $bolsa = session('errors')?->getBag('default');
    $sugerido = $disponiveis->contains('id', $interesse?->imovel_id) ? $interesse->imovel_id : $compativeis->first()?->id;
    $rotuloImovel = fn ($i) => $i->codigo.' - '.$i->tipo.' em '.($i->bairro ?: $i->cidade);
@endphp
{{-- v-pre: o Vue não interpreta o que foi digitado por pessoas. --}}
<div v-pre data-imobiliaria class="imo imo-caixa imo-pilha">
    @if ($bolsa?->any())<div class="imo-erro" role="alert">@foreach ($bolsa->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

    @if ($pode('whatsapp') && $lead->person_id)
        <section>
            <h2>WhatsApp</h2>
            <div class="imo-conversa" data-conversa="{{ route('admin.imobiliaria.whatsapp.conversa', $lead->id) }}" tabindex="0" aria-label="Mensagens">@include('imobiliaria::whatsapp.conversa')</div>
            @if ($pode('whatsapp.enviar'))
                <form method="POST" action="{{ route('admin.imobiliaria.whatsapp.enviar', $lead->id) }}" onsubmit="this.querySelector('button').disabled = true">@csrf
                    <label><span>Sua resposta</span><textarea name="texto" rows="2" maxlength="4000" required>{{ old('texto') }}</textarea></label>
                    <button class="primary-button" style="margin-top:8px">Enviar</button>
                </form>
            @endif
        </section>
        @pushOnce('scripts')
            <script>
                window.addEventListener('load', () => setTimeout(() => {
                    const caixa = document.querySelector('[data-conversa]');
                    caixa.scrollTop = caixa.scrollHeight;
                    setInterval(async () => {
                        if (document.hidden) return;
                        const r = await fetch(caixa.dataset.conversa).catch(() => null);
                        if (! r?.ok || r.redirected) return;
                        const html = await r.text();
                        if (html === caixa.dataset.ultima) return;
                        const noFim = caixa.scrollHeight - caixa.scrollTop - caixa.clientHeight < 60;
                        caixa.dataset.ultima = html;
                        caixa.innerHTML = html;
                        if (noFim) caixa.scrollTop = caixa.scrollHeight;
                    }, 8000);
                }, 0));
            </script>
        @endPushOnce
    @endif

    <section>
        <h2>O que o cliente procura</h2>
        @if ($interesse)
            <p>{{ implode(', ', array_filter([
                $interesse->finalidade === 'aluguel' ? 'Alugar' : 'Comprar', $interesse->tipos ? implode(' ou ', $interesse->tipos) : 'qualquer tipo',
                $interesse->cidades ? 'em '.implode(' ou ', $interesse->cidades) : null, $interesse->bairros ? 'de preferência '.implode(' ou ', $interesse->bairros) : null,
                $interesse->quartos_min ? $interesse->quartos_min.'+ quartos' : null, $interesse->valor_max ? 'até '.core()->formatBasePrice($interesse->valor_max) : null,
            ])) }}</p>
        @else
            <p class="imo-suave">Preencha para ver os imóveis que combinam.</p>
        @endif
        @if ($pode('leads.interesse'))
            <details @if (! $interesse) open @endif><summary>{{ $interesse ? 'Mudar' : 'Preencher' }}</summary>
                <form method="POST" action="{{ route('admin.imobiliaria.interesses.update', $lead->id) }}">@csrf @method('PUT')
                    <div class="imo-grade">
                        <label><span>Quer</span><select name="finalidade"><option value="venda">Comprar</option><option value="aluguel" @selected($interesse?->finalidade === 'aluguel')>Alugar</option></select></label>
                        <label><span>Valor até</span><input type="number" name="valor_max" min="1" step="0.01" value="{{ $interesse?->valor_max }}"></label>
                        <label><span>Quartos, no mínimo</span><input type="number" name="quartos_min" min="1" value="{{ $interesse?->quartos_min }}"></label>
                        <label><span>Bairros, separados por vírgula</span><input name="bairros" value="{{ implode(', ', $interesse?->bairros ?? []) }}"></label>
                        <label><span>Tipos (vários com Ctrl ou Cmd)</span><select name="tipos[]" multiple size="4">@foreach (\Vital\Imobiliaria\Models\Imovel::TIPOS as $t)<option @selected(in_array($t, $interesse?->tipos ?? []))>{{ $t }}</option>@endforeach</select></label>
                        <label><span>Cidades (várias com Ctrl ou Cmd)</span><select name="cidades[]" multiple size="4">@foreach ($cidades as $c)<option @selected(in_array($c, $interesse?->cidades ?? []))>{{ $c }}</option>@endforeach</select></label>
                    </div>
                    <button class="secondary-button" style="margin-top:12px">Salvar interesse</button>
                </form>
            </details>
        @endif
    </section>

    @if ($interesse)
        <section>
            <h2>Imóveis compatíveis</h2>
            @forelse ($compativeis as $i)
                <div class="imo-linha">
                    @if ($i->fotos)<img src="{{ $i->fotos[0] }}" alt="" loading="lazy">@endif
                    <div class="imo-cresce">
                        @if ($pode('imoveis.view'))<a class="text-brandColor" href="{{ route('admin.imobiliaria.imoveis.view', $i->id) }}">{{ $rotuloImovel($i) }}</a>@else{{ $rotuloImovel($i) }}@endif
                        <p class="imo-suave">{{ $i->precoFormatado() }}{{ $i->quartos ? ', '.$i->quartos.' quartos' : '' }}</p>
                    </div>
                    @if ($interesse->imovel_id === $i->id)<span class="imo-selo">Pedido pelo cliente</span>@endif
                    <span class="imo-selo">{{ $i->nota }}% compatível</span>
                    @if ($pode('whatsapp.enviar') && $lead->person_id)
                        <form method="POST" action="{{ route('admin.imobiliaria.whatsapp.imovel', $lead->id) }}" onsubmit="this.querySelector('button').disabled = true">@csrf<input type="hidden" name="imovel_id" value="{{ $i->id }}"><button class="secondary-button">Enviar no WhatsApp</button></form>
                    @endif
                </div>
            @empty
                <p class="imo-suave">Nenhum imóvel disponível combina. Tente ampliar o valor ou a cidade.</p>
            @endforelse
        </section>
    @endif

    @if ($visitas->isNotEmpty() || $pode('visitas.create'))
        <section>
            <h2>Visitas</h2>
            @foreach ($visitas as $x)
                <div class="imo-linha">
                    <div class="imo-cresce"><strong>{{ $x->inicio->format('d/m/Y H:i') }}</strong>, {{ $rotuloImovel($x->imovel) }}<p class="imo-suave">{{ $x->corretor?->name }}{{ $x->nota ? ', nota '.$x->nota : '' }}{{ $x->retorno ? ': '.$x->retorno : '' }}</p></div>
                    <span class="imo-selo">{{ $x::SITUACOES[$x->situacao] }}</span>
                    @if ($x->situacao === 'agendada' && $pode('visitas.edit'))
                        <form class="imo-em-linha" method="POST" action="{{ route('admin.imobiliaria.visitas.realizar', $x->id) }}">@csrf @method('PUT')
                            <input type="number" name="nota" min="1" max="5" placeholder="Nota 1-5" aria-label="Nota de 1 a 5"><input name="retorno" placeholder="O que achou?" aria-label="Retorno do cliente"><button class="secondary-button">Concluir</button>
                        </form>
                        <form method="POST" action="{{ route('admin.imobiliaria.visitas.cancelar', $x->id) }}">@csrf @method('PUT')<button class="transparent-button">Cancelar</button></form>
                    @endif
                </div>
            @endforeach
            @if ($pode('visitas.create'))
                <details @if ($bolsa?->has('inicio')) open @endif><summary>Agendar visita</summary>
                    <form method="POST" action="{{ route('admin.imobiliaria.visitas.store', $lead->id) }}">@csrf
                        <div class="imo-grade">
                            <label><span>Imóvel</span><select name="imovel_id" required>@foreach ($disponiveis as $i)<option value="{{ $i->id }}" @selected($sugerido === $i->id)>{{ $rotuloImovel($i) }}</option>@endforeach</select></label>
                            <label><span>Corretor</span><select name="user_id" required>@foreach ($corretores as $c)<option value="{{ $c->id }}" @selected($c->id === ($lead->user_id ?? auth()->guard('user')->id()))>{{ $c->name }}</option>@endforeach</select></label>
                            <label><span>Quando</span><input type="datetime-local" name="inicio" value="{{ old('inicio') }}" required></label>
                            <label><span>Duração</span><select name="duracao"><option value="30">30 min</option><option value="60" selected>1 hora</option><option value="120">2 horas</option></select></label>
                        </div>
                        <button class="primary-button" style="margin-top:12px">Agendar</button>
                    </form>
                </details>
            @endif
        </section>
    @endif

    @if ($propostas->isNotEmpty() || $pode('propostas.create'))
        <section>
            <h2>Propostas</h2>
            @foreach ($propostas as $p)
                <div class="imo-linha">
                    <div class="imo-cresce"><strong>{{ core()->formatBasePrice($p->valor) }}</strong>, {{ $rotuloImovel($p->imovel) }}<p class="imo-suave">{{ $p->condicoes }}{{ $p->comissao_valor ? ' Comissão: '.core()->formatBasePrice($p->comissao_valor) : '' }}</p></div>
                    <span class="imo-selo">{{ $p::SITUACOES[$p->situacao] }}</span>
                    @if ($p->situacao === 'enviada' && $pode('propostas.edit'))
                        <form method="POST" action="{{ route('admin.imobiliaria.propostas.aceitar', $p->id) }}">@csrf @method('PUT')<button class="primary-button">Aceitar</button></form>
                        <form method="POST" action="{{ route('admin.imobiliaria.propostas.recusar', $p->id) }}">@csrf @method('PUT')<button class="secondary-button">Recusar</button></form>
                    @endif
                </div>
            @endforeach
            @if ($pode('propostas.create'))
                <details><summary>Registrar proposta</summary>
                    <form method="POST" action="{{ route('admin.imobiliaria.propostas.store', $lead->id) }}">@csrf
                        <div class="imo-grade">
                            <label><span>Imóvel</span><select name="imovel_id" required>@foreach ($disponiveis as $i)<option value="{{ $i->id }}" @selected($sugerido === $i->id)>{{ $rotuloImovel($i) }}</option>@endforeach</select></label>
                            <label><span>Valor</span><input type="number" name="valor" min="1" step="0.01" required></label>
                            <label class="imo-larga"><span>Condições</span><textarea name="condicoes" rows="2"></textarea></label>
                        </div>
                        <button class="primary-button" style="margin-top:12px">Registrar</button>
                    </form>
                </details>
            @endif
        </section>
    @endif
</div>
