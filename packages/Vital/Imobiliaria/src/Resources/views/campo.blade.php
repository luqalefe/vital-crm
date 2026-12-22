<label><span>{{ $rotulo }}</span><input type="{{ $tipo }}" name="{{ $c }}" value="{{ old($c, $imovel->{$c}) }}" {{ $extra }}>@error($c)<small class="imo-erro">{{ $message }}</small>@enderror</label>
