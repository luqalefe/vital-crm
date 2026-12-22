@include('imobiliaria::estilo')
<x-admin::layouts>
    <x-slot:title>Imóvel {{ $imovel->codigo }}</x-slot>
    {{-- v-pre: o Vue não interpreta o que foi digitado por pessoas. --}}
    <div v-pre data-imobiliaria class="imo imo-pilha">
        <div class="imo-caixa imo-topo">
            <div><a href="{{ route('admin.imobiliaria.imoveis.index') }}" class="text-brandColor">Imóveis</a><h1>{{ $imovel->titulo }}</h1></div>
            @if (bouncer()->hasPermission('imoveis.edit'))<a class="primary-button" href="{{ route('admin.imobiliaria.imoveis.edit', $imovel->id) }}">Editar</a>@endif
        </div>
        <div class="imo-caixa">
            <h2>{{ $imovel->precoFormatado() }}</h2>
            <dl class="imo-grade">
                @foreach (array_filter([
                    'Código' => $imovel->codigo, 'Situação' => $imovel::SITUACOES[$imovel->situacao], 'Finalidade' => $imovel::FINALIDADES[$imovel->finalidade], 'Tipo' => $imovel->tipo,
                    'Bairro' => $imovel->bairro, 'Cidade' => $imovel->cidade, 'Quartos' => $imovel->quartos, 'Suítes' => $imovel->suites, 'Banheiros' => $imovel->banheiros, 'Vagas' => $imovel->vagas,
                    'Área' => $imovel->area ? number_format($imovel->area, 2, ',', '.').' m²' : null, 'Condomínio' => $imovel->condominio ? core()->formatBasePrice($imovel->condominio) : null,
                    'IPTU' => $imovel->iptu ? core()->formatBasePrice($imovel->iptu) : null, 'Comissão' => $imovel->comissao ? (float) $imovel->comissao.'%' : null,
                    'Exclusividade até' => $imovel->exclusividade_ate?->format('d/m/Y'), 'Corretor' => $imovel->corretor?->name, 'No site' => $imovel->publicado ? 'Sim' : 'Não',
                    'Endereço' => $sigilo ? $imovel->endereco : null, 'CEP' => $sigilo ? $imovel->cep : null, 'Proprietário' => $sigilo ? $imovel->proprietario?->name : null,
                ]) as $rotulo => $valor)
                    <div><dt class="imo-suave">{{ $rotulo }}</dt><dd><strong>{{ $valor }}</strong></dd></div>
                @endforeach
            </dl>
            @if ($imovel->descricao)<p style="margin-top:16px;white-space:pre-line">{{ $imovel->descricao }}</p>@endif
        </div>
        @if ($imovel->fotos)<div class="imo-caixa imo-fotos">@foreach ($imovel->fotos as $foto)<a href="{{ $foto }}" target="_blank" rel="noreferrer"><img src="{{ $foto }}" alt="Foto {{ $loop->iteration }}" loading="lazy"></a>@endforeach</div>@endif
    </div>
</x-admin::layouts>
