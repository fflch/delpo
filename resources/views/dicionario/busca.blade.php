@extends('layouts.app') @section('titulo', "Busca: $q")
@section('content')
<div style="margin-bottom:22px">@include('partes.busca')</div>
@if($ls->total())
<div class="cartao"><p class="fraco">{{ number_format($ls->total(), 0, ',', '.') }} resultados para “{{ $q }}”. Primeiro a palavra exata, depois grafias equivalentes, flexões e palavras que começam assim.</p>
@include('partes.lemas')</div>
{{ $ls->links() }}
@else
<div class="cartao"><h1>Nada encontrado para “{{ $q }}”</h1>
<ul><li>Use <b>*</b> no lugar de letras que faltam: <a href="{{ route('busca', ['q' => mb_substr($q, 0, max(2, mb_strlen($q) - 2)).'*']) }}">{{ mb_substr($q, 0, max(2, mb_strlen($q) - 2)) }}*</a></li>
<li>Veja se ela aparece nos textos: <a href="{{ route('concordanciador', ['q' => $q]) }}">procurar no Concordanciador</a></li>
<li>Confira a grafia atual: <a href="{{ route('ortografia', ['q' => $q]) }}">Grafia antiga e flexões</a></li>
@can('nivel', 3)<li><a href="{{ route('ficha', ['forma' => $q]) }}">Cadastrar “{{ $q }}”</a></li>@endcan</ul></div>
@endif
@endsection
