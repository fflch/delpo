@extends('layouts.app')
@php use App\Support\{Texto, Etimologia}; $f = fn ($x) => number_format($x, 0, ',', '.'); @endphp
@section('content')
<section class="procura">
  <div>
    <h1>Procurar verbetes</h1>
    <div class="linha">@include('partes.busca', ['foco' => true])<a class="ajd" href="{{ route('ajuda') }}#consultar" title="Como consultar" aria-label="Como consultar">?</a></div>
    <p class="fraco peq" style="margin-top:12px">Vale grafia antiga (<a href="{{ route('busca', ['q' => 'pharmacia']) }}">pharmacia</a>), flexão (<a href="{{ route('busca', ['q' => 'fizeram']) }}">fizeram</a>) e máscara (<a href="{{ route('busca', ['q' => 'abac*']) }}">abac*</a>). <a href="{{ route('busca.avancada') }}">Busca avançada</a></p>
    <ul class="numeros"><li><b>{{ $f($n['lemas']) }}</b><span>palavras</span></li><li><b>{{ $f($n['etimologias']) }}</b><span>etimologias</span></li><li><b>{{ $f($n['datados']) }}</b><span>palavras datadas</span></li><li><b>{{ $f($n['obras']) }}</b><span>obras no corpus</span></li></ul>
  </div>
  <details class="oque" open><summary>O que é o DELPo?</summary>
    <p>É um dicionário etimológico da língua portuguesa. Mostra de onde vem cada palavra, quando ela aparece pela primeira vez nos textos reunidos e o trecho original em que está.</p>
    <p>É feito de forma colaborativa por pesquisadores da USP, no NEHiLP. <a href="{{ route('pagina') }}">Saiba mais</a></p></details>
</section>
@if($dia)
@php $a = $dia->acepcoes->first(fn ($x) => filled($x->etimologia)); @endphp
<section class="cartao"><h2>Palavra do dia: <a href="{{ route('verbete', $dia) }}">{{ $dia->lema }}</a></h2>
<p>{!! Etimologia::exibir($a->etimologia) !!}. @if($a->definicao){!! Texto::html($a->definicao) !!}@endif Primeira atestação no corpus: {{ Texto::data($dia->data_min) }}.</p>
<p class="peq"><a href="{{ route('verbete.aleatorio') }}">Ver outra palavra ao acaso</a></p></section>
@endif
<h2>O que dá para fazer aqui</h2>
<div class="grade" style="margin-bottom:26px">
@foreach([['busca.avancada', 'Busca avançada', 'Cruze significado, origem, classe, data e obra. Por exemplo: palavras do tupi usadas antes de 1800.'], ['origens', 'Origens', 'Quantas palavras vieram do latim, do tupi, do árabe… e por quais processos se formaram.'], ['afixos', 'Prefixos e sufixos', 'Todas as palavras em -eiro, -ismo, des-, com a época em que aparecem.'],
 ['concordanciador', 'Concordanciador', 'Cada ocorrência de uma palavra nos textos, alinhada com o que vem antes e depois.'], ['ngram', 'N-Gram', 'Compare a frequência de palavras e expressões do século XVI ao XXI.'], ['moedor', 'Moedor', 'Cole um texto datado e descubra quais palavras são mais antigas do que se sabia.'],
 ['metaplasmador', 'Metaplasmador', 'Digite uma palavra latina e veja como ela teria evoluído até o português.'], ['ortografia', 'Grafia antiga e flexões', 'Converta “naçaõ” em “nação” e liste todas as flexões de um verbo.'], ['obras', 'Obras do corpus', 'Leia os textos, de cartas do século XVI a jornais do século XX.']] as [$r, $t, $d])
<a class="ferr" href="{{ route($r) }}"><b>{{ $t }}</b><span>{{ $d }}</span></a>
@endforeach
</div>
<div class="dica"><b>Primeira visita?</b> A <a href="{{ route('ajuda') }}">página de ajuda</a> mostra como consultar e, para quem é da equipe, como cadastrar obras, palavras e datas.</div>
@endsection
