@forelse ($mensagens as $m)
    <div class="imo-fala {{ $m->direcao === 'saida' ? 'imo-nossa' : '' }}">
        @if ($m->tipo !== 'texto')<strong>{{ $m::TIPOS[$m->tipo] ?? 'Mensagem' }}{{ $m->direcao === 'entrada' ? ' (abra no celular)' : '' }}</strong>@endif
        <p>{{ $m->texto }}</p>
        <small>{{ $m->enviada_em->format('d/m H:i') }}@if ($m->direcao === 'saida'), {{ $m::SITUACOES[$m->situacao] ?? $m->situacao }}{{ $m->autor ? ' por '.$m->autor->name : '' }}@endif</small>
    </div>
@empty
    <p class="imo-suave">Nenhuma mensagem ainda.</p>
@endforelse
