@extends('layouts.app') @section('titulo', $i->forma) @php use App\Support\Corpus; @endphp
@section('content')
<p><a href="{{ route('moagem', [$i->moagem_id, 'classe' => $i->classificacao]) }}">{{ $i->moagem->obra->titulo }}</a></p><h1>{{ $i->forma }}</h1><p class="fraco">{{ \App\Services\Moedor::CLASSES[$i->classificacao][0] ?? '' }}</p>
<div class="cartao">@foreach($i->ocorrencias as $o)@if($o->contexto)<blockquote class="abona"><p>{!! Corpus::exibir($o->contexto->conteudo, $i->forma) !!}</p>@can('nivel', 3)<a class="etq ouro" href="{{ route('ficha', ['contexto' => $o->contexto_id, 'forma' => $o->forma ?: $i->forma, 'item' => $i->id]) }}">datar neste trecho</a>@endcan</blockquote>@endif @endforeach</div>
@endsection
