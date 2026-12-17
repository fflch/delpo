@extends('layouts.app') @section('titulo', 'Busca avançada')
@php $v = fn ($k) => $f[$k] ?? ''; @endphp
@section('content')
<h1>Busca avançada</h1>
<p class="intro">Preencha só o que interessa. Os campos se somam: cada um restringe mais o resultado. Em qualquer campo de palavra, <b>*</b> vale por várias letras e <b>?</b> por uma.</p>
<form class="cartao" action="{{ route('busca.avancada') }}">
<div class="campos">
  <div class="campo"><label for="q">Palavra</label><input id="q" name="q" value="{{ $v('q') }}" placeholder="*eiro, c?sa"></div>
  <div class="campo"><label for="em">Procurar em</label><select id="em" name="em"><option value="">Lema (forma de dicionário)</option><option value="flexao" @selected($v('em') === 'flexao')>Flexão</option><option value="variante" @selected($v('em') === 'variante')>Grafia que aparece nos textos</option></select></div>
  <div class="campo"><label for="definicao">Definição contém</label><input id="definicao" name="definicao" value="{{ $v('definicao') }}" placeholder="planta"></div>
  <div class="campo"><label for="etimologia">Etimologia contém</label><input id="etimologia" name="etimologia" value="{{ $v('etimologia') }}" placeholder="manus"></div>
  <div class="campo"><label for="origem">Língua de origem</label><select id="origem" name="origem"><option value="">Qualquer</option>@foreach($origens as $o => $n)<option value="{{ $o }}" @selected($v('origem') === $o)>{{ $o }} ({{ $n }})</option>@endforeach</select></div>
  <div class="campo"><label for="processo">Processo de formação</label><select id="processo" name="processo"><option value="">Qualquer</option>@foreach($processos as $o => $n)<option value="{{ $o }}" @selected($v('processo') === $o)>{{ $o }} ({{ $n }})</option>@endforeach</select></div>
  <div class="campo"><label for="elemento">Formada com</label><input id="elemento" name="elemento" value="{{ $v('elemento') }}" placeholder="ismo, des-, mar"><small>Base, prefixo ou sufixo citado na etimologia</small></div>
  <div class="campo"><label for="semantica">Classe semântica</label><input id="semantica" name="semantica" value="{{ $v('semantica') }}" list="sem" placeholder="Vegetal"><datalist id="sem">@foreach($semanticas as $s => $n)<option value="{{ $s }}">{{ $n }}</option>@endforeach</datalist></div>
  <div class="campo"><label for="classe">Classe gramatical</label><select id="classe" name="classe"><option value="">Qualquer</option>@foreach($classes as $g => $cs)<optgroup label="{{ $g }}">@if(count($cs) > 1)<option value="{{ $g }}" @selected($v('classe') === $g)>{{ $g }} (todos)</option>@endif @foreach($cs as $c)@php $c2 = str_replace(' gênero indeterminado', '', $c); @endphp<option value="{{ $c2 }}" @selected($v('classe') === $c2 && (count($cs) > 1 || $g === $c))>{{ $c }}</option>@endforeach</optgroup>@endforeach</select></div>
  <div class="campo"><label for="flexao">Flexão</label><select id="flexao" name="flexao"><option value="">Qualquer</option>@foreach($flexoes as $g => $fs)<optgroup label="{{ $g }}">@foreach($fs as $x)<option @selected($v('flexao') === $x)>{{ $x }}</option>@endforeach</optgroup>@endforeach</select></div>
  <div class="campo"><label for="de">Primeira atestação de</label><input id="de" name="de" value="{{ $v('de') }}" placeholder="1700"></div>
  <div class="campo"><label for="ate">até</label><input id="ate" name="ate" value="{{ $v('ate') }}" placeholder="1800"></div>
  <div class="campo"><label for="obra">Aparece na obra</label><select id="obra" name="obra"><option value="">Qualquer</option>@foreach($obras as [$i, $t])<option value="{{ $i }}" @selected((int) $v('obra') === $i)>{{ $t }}</option>@endforeach</select></div>
  <div class="campo"><label for="situacao">Situação</label><select id="situacao" name="situacao"><option value="">Todas</option><option value="atestado" @selected($v('situacao') === 'atestado')>Com data</option><option value="ficha" @selected($v('situacao') === 'ficha')>Com ficha completa</option><option value="provisorio" @selected($v('situacao') === 'provisorio')>Só etimologia (provisório)</option></select></div>
  <div class="campo"><label for="ordem">Ordenar por</label><select id="ordem" name="ordem"><option value="">Ordem alfabética</option><option value="data" @selected($v('ordem') === 'data')>Mais antigas</option><option value="frequencia" @selected($v('ordem') === 'frequencia')>Mais atestadas</option></select></div>
</div>
<div class="acoes"><button class="bt">Buscar</button><a class="bt leve" href="{{ route('busca.avancada') }}">Limpar</a></div>
</form>
@if($ls)
<div class="cartao"><p class="fraco">{{ number_format($ls->total(), 0, ',', '.') }} {{ $ls->total() === 1 ? 'palavra' : 'palavras' }}.</p>@include('partes.lemas')</div>{{ $ls->links() }}
@else
<div class="dica"><b>Exemplos</b><ul style="margin:.4em 0 0"><li><a href="{{ route('busca.avancada', ['origem' => 'tupi', 'ate' => '1800', 'ordem' => 'data']) }}">Palavras do tupi atestadas até 1800</a></li><li><a href="{{ route('busca.avancada', ['semantica' => 'Vegetal', 'situacao' => 'atestado']) }}">Nomes de plantas com data</a></li><li><a href="{{ route('busca.avancada', ['elemento' => 'ismo', 'de' => '1800', 'ate' => '1900']) }}">Palavras em -ismo surgidas no século XIX</a></li><li><a href="{{ route('busca.avancada', ['q' => 'ph*', 'em' => 'variante']) }}">Grafias com ph</a></li></ul></div>
@endif
@endsection
