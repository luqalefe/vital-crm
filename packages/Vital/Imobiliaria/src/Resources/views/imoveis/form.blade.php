@include('imobiliaria::estilo')
@php
    $v = fn ($c) => old($c, $imovel->{$c});
    $texto = fn ($c, $rotulo, $tipo = 'text', $extra = '') => compact('c', 'rotulo', 'tipo', 'extra');
@endphp
<x-admin::layouts>
    <x-slot:title>{{ $imovel->exists ? 'Editar imóvel '.$imovel->codigo : 'Cadastrar imóvel' }}</x-slot>
    <div v-pre data-imobiliaria class="imo">
        <form class="imo-pilha" method="POST" action="{{ $imovel->exists ? route('admin.imobiliaria.imoveis.update', $imovel->id) : route('admin.imobiliaria.imoveis.store') }}">
            @csrf @if ($imovel->exists) @method('PUT') @endif
            <div class="imo-caixa imo-topo">
                <div><a href="{{ route('admin.imobiliaria.imoveis.index') }}" class="text-brandColor">Imóveis</a><h1>{{ $imovel->exists ? 'Editar imóvel '.$imovel->codigo : 'Cadastrar imóvel' }}</h1></div>
                <button class="primary-button">Salvar imóvel</button>
            </div>
            @if ($errors->any())<div class="imo-caixa imo-erro" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

            <div class="imo-caixa"><h2>Imóvel</h2><div class="imo-grade">
                @include('imobiliaria::campo', $texto('codigo', 'Código', 'text', 'required maxlength=30'))
                @include('imobiliaria::selecao', ['c' => 'finalidade', 'rotulo' => 'Finalidade', 'opcoes' => $imovel::FINALIDADES])
                @include('imobiliaria::selecao', ['c' => 'tipo', 'rotulo' => 'Tipo', 'opcoes' => collect($imovel::TIPOS)->push($imovel->tipo)->filter()->unique()->mapWithKeys(fn ($t) => [$t => $t])])
                @include('imobiliaria::selecao', ['c' => 'situacao', 'rotulo' => 'Situação', 'opcoes' => $imovel::SITUACOES])
                <div class="imo-larga">@include('imobiliaria::campo', $texto('titulo', 'Título', 'text', 'required maxlength=255'))</div>
                <label class="imo-larga"><span>Descrição</span><textarea name="descricao" rows="4">{{ $v('descricao') }}</textarea></label>
            </div></div>

            <div class="imo-caixa"><h2>Local e tamanho</h2><div class="imo-grade">
                @include('imobiliaria::campo', $texto('cidade', 'Cidade', 'text', 'required maxlength=80'))
                @include('imobiliaria::campo', $texto('bairro', 'Bairro'))
                @foreach (['quartos' => 'Quartos', 'suites' => 'Suítes', 'banheiros' => 'Banheiros', 'vagas' => 'Vagas'] as $c => $r)
                    @include('imobiliaria::campo', $texto($c, $r, 'number', 'min=0'))
                @endforeach
                @include('imobiliaria::campo', $texto('area', 'Área (m²)', 'number', 'min=0 step=0.01'))
            </div></div>

            <div class="imo-caixa"><h2>Valores e contrato</h2><div class="imo-grade">
                @include('imobiliaria::campo', $texto('valor', 'Valor (vazio: sob consulta)', 'number', 'min=0 step=0.01'))
                @include('imobiliaria::campo', $texto('condominio', 'Condomínio', 'number', 'min=0 step=0.01'))
                @include('imobiliaria::campo', $texto('iptu', 'IPTU', 'number', 'min=0 step=0.01'))
                @include('imobiliaria::campo', $texto('comissao', 'Comissão (%)', 'number', 'min=0 max=100 step=0.01'))
                <label><span>Exclusividade até</span><input type="date" name="exclusividade_ate" value="{{ old('exclusividade_ate', $imovel->exclusividade_ate?->format('Y-m-d')) }}"></label>
                @include('imobiliaria::selecao', ['c' => 'user_id', 'rotulo' => 'Corretor responsável', 'vazio' => 'Ninguém', 'opcoes' => $corretores->pluck('name', 'id')])
            </div></div>

            @if ($sigilo)
                <div class="imo-caixa"><h2>Dados internos</h2><div class="imo-grade">
                    @include('imobiliaria::campo', $texto('endereco', 'Endereço'))
                    @include('imobiliaria::campo', $texto('cep', 'CEP', 'text', 'maxlength=9'))
                    @include('imobiliaria::selecao', ['c' => 'proprietario_id', 'rotulo' => 'Proprietário', 'vazio' => 'Não informado', 'opcoes' => $pessoas->pluck('name', 'id')])
                </div></div>
            @endif

            <div class="imo-caixa"><h2>Site</h2>
                @foreach (['publicado' => 'Mostrar no site', 'destaque' => 'Destacar na página inicial'] as $c => $r)
                    <p style="margin-bottom:8px"><input type="hidden" name="{{ $c }}" value="0"><label><input type="checkbox" name="{{ $c }}" value="1" @checked($v($c))> {{ $r }}</label></p>
                @endforeach
                <label><span>Fotos (um link https por linha)</span><textarea name="fotos" rows="5">{{ is_array($v('fotos')) ? implode("\n", $v('fotos')) : $v('fotos') }}</textarea></label>
            </div>
        </form>
    </div>
</x-admin::layouts>
