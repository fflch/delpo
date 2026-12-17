@extends('layouts.app') @section('titulo', 'Prefixos e sufixos') @php use App\Support\Texto; $tr = fn ($a) => $tipo === 'sufixo' && !str_starts_with($a, '-') ? '-'.$a : $a; @endphp
@section('content')
<h1>Prefixos e sufixos</h1><p class="intro">Escolha um afixo para ver as palavras formadas com ele, da mais antiga à mais recente. O número é a quantidade de etimologias que o citam.</p>
<div class="abas"><a href="{{ route('afixos') }}" @if($tipo === 'sufixo') aria-current="true" @endif>Sufixos</a><a href="{{ route('afixos', ['tipo' => 'prefixo']) }}" @if($tipo === 'prefixo') aria-current="true" @endif>Prefixos e elementos iniciais</a></div>
@if($ls)<div class="cartao"><div class="tit"><h2>Palavras com {{ $tr($afixo) }}</h2><span class="fraco">{{ number_format($ls->total(), 0, ',', '.') }} palavras</span></div>
@if($sec)<div class="graf" data-g="{{ json_encode(['tipo' => 'coluna', 'alt' => 190, 'titulo' => 'Palavras com '.$tr($afixo).' por século', 'x' => array_map(fn ($s) => Texto::seculo((int) $s * 100 + 1), array_keys($sec)), 'rot' => array_map(fn ($s) => 'Século '.Texto::seculo((int) $s * 100 + 1), array_keys($sec)), 'un' => 'palavras', 'series' => [['nome' => 'palavras', 'v' => array_values($sec)]]]) }}"></div><p class="peq fraco">Século da primeira atestação, só palavras datadas.</p>@endif
@include('partes.lemas')</div>{{ $ls->links() }}<hr>@endif
<div class="cartao"><ul class="nuvem">@foreach($lista as $a => $n)<li><a class="etq {{ (string) $a === $afixo ? 'ouro' : '' }}" href="{{ route('afixos', ['tipo' => $tipo, 'afixo' => $a]) }}">{{ $tr((string) $a) }} {{ number_format($n, 0, ',', '.') }}</a></li>@endforeach</ul></div>
@endsection
