@extends('layouts.app') @section('titulo', "Índice: $letra")
@section('content')
<h1>Índice alfabético</h1>
<ul class="letras">@foreach([...range('A', 'Z'), '#'] as $l)<li><a href="{{ route('indice', $l === '#' ? '0' : $l) }}" @if($l === $letra) aria-current="true" @endif title="{{ $l === '#' ? 'Números e símbolos' : '' }}">{{ $l }}</a></li>@endforeach</ul>
<ul class="nuvem" style="margin-bottom:18px">@foreach($prefixos as $p => $n)<li><a class="etq {{ $pre === (string) $p ? 'ouro' : '' }}" href="{{ route('indice', [$letra === '#' ? '0' : $letra, 'prefixo' => $p]) }}">{{ $p }}</a></li>@endforeach</ul>
<div class="cartao"><div class="tit"><p class="fraco" style="margin:0">{{ number_format($ls->total(), 0, ',', '.') }} palavras. O ano é o da primeira atestação.</p>
@if(request()->boolean('datados'))<a href="{{ request()->fullUrlWithoutQuery(['datados', 'page']) }}">Mostrar todas</a>@else<a href="{{ request()->fullUrlWithQuery(['datados' => 1, 'page' => null]) }}">Só as que têm data</a>@endif</div>
<ul class="colunas">@foreach($ls as $l)<li><a href="{{ route('verbete', $l) }}" class="{{ $l->provisorio ? 'prov' : '' }}">{{ $l->lema }}</a>@if($l->data_min) <small>{{ substr($l->data_min, 0, 4) }}</small>@endif</li>@endforeach</ul></div>{{ $ls->links() }}
@endsection
