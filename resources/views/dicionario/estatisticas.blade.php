@extends('layouts.app') @section('titulo', 'Estatísticas')
@php $f = fn ($x) => number_format($x, 0, ',', '.'); $barras = function ($d, $url = null) { return ['d' => $d, 'm' => max([1, ...array_values($d)]), 'url' => $url]; };
$col = fn ($d, $t, $un) => json_encode(['tipo' => 'coluna', 'titulo' => $t, 'x' => array_keys($d), 'rot' => array_map(fn ($p) => $p.'–'.($p + 49), array_keys($d)), 'un' => $un, 'series' => [['nome' => $un, 'v' => array_values($d)]]]); @endphp
@section('content')
<h1>O dicionário em números</h1>
<div class="cartao"><dl class="ficha"><dt>Palavras (lemas)</dt><dd><b>{{ $f($n['lemas']) }}</b>, das quais {{ $f($n['fichas']) }} com ficha; as outras têm só a etimologia</dd><dt>Acepções</dt><dd><b>{{ $f($n['acepcoes']) }}</b></dd><dt>Flexões e grafias</dt><dd><b>{{ $f($n['flexoes']) }}</b> flexões e <b>{{ $f($n['variantes']) }}</b> grafias</dd><dt>Atestações</dt><dd><b>{{ $f($n['atestacoes']) }}</b> trechos datados</dd><dt>Corpus</dt><dd><b>{{ $f($n['obras']) }}</b> obras, {{ $f($n['contextos']) }} contextos, {{ $f($n['palavras']) }} palavras</dd></dl></div>
<div class="grade dois">
<section class="cartao"><h2>Primeiras atestações por período</h2><div class="graf" data-g="{{ $col($dec, 'Primeiras atestações por período', 'palavras') }}"></div><p class="peq fraco">Data em que a palavra aparece pela primeira vez no corpus do DELPo, não na língua.</p></section>
<section class="cartao"><h2>Tamanho do corpus por período</h2><div class="graf" data-g="{{ $col($corpus, 'Palavras do corpus por período', 'palavras') }}"></div><p class="peq fraco">Compare com o gráfico ao lado: onde há mais texto, há mais estreias.</p></section>
@foreach([['Classes gramaticais', $morf, 'classe', 'busca.avancada'], ['Classes semânticas mais usadas', $sem, 'semantica', 'busca.avancada'], ['Gêneros das obras', $generos, 'genero', 'obras'], ['Universos discursivos', $universos, 'universo', 'obras']] as [$t, $d, $k, $r])
<section class="cartao"><h2>{{ $t }}</h2><div class="hb">@php $m = max([1, ...array_values($d)]); @endphp @foreach($d as $x => $q)<a href="{{ route($r, [$k => $x]) }}">{{ $x }}</a><i style="width:{{ max(.5, $q / $m * 100) }}%"></i><span>{{ $f($q) }}</span>@endforeach</div></section>@endforeach
</div>
<section class="cartao"><h2>Palavras com mais atestações</h2><ul class="nuvem">@foreach($atest as $l)<li><a class="etq" href="{{ route('verbete', $l['id']) }}">{{ $l['lema'] }} {{ $l['n_atestacoes'] }}</a></li>@endforeach</ul></section>
<p><a href="{{ route('produtividade') }}">Quem datou e inseriu os textos</a></p>
@endsection
