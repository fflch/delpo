@extends('layouts.app') @section('titulo', $p->titulo) @php use App\Models\Pagina; $t = $en ? $p->conteudo_en : $p->conteudo; @endphp
@section('content')
@can('nivel', 4)<p class="acoes naoimp">@if(!$p->publicada)<span class="etq laranja">rascunho, só moderadores veem</span>@endif <a class="bt mini" href="{{ route('paginas.editar', $p) }}">Editar esta página</a> <a class="bt mini leve" href="{{ route('paginas.criar', ['grupo' => $p->grupo]) }}">Nova página</a> <a class="bt mini leve" href="{{ route('paginas') }}">Organizar páginas</a></p>@endcan
<div class="lado"><article class="cartao texto-pag">@if($p->conteudo_en)<p class="peq">@if($en)<a href="{{ route('pagina', $p->slug) }}">Ler em português</a>@else<a href="{{ route('pagina', [$p->slug, 'lang' => 'en']) }}">Read in English</a>@endif</p>@endif
<h1>{{ $p->titulo }}</h1><div @if($en) lang="en" @endif>{!! \App\Support\Texto::pagina($t) ?: '<p>Esta página ainda não tem texto.</p>' !!}</div>@if($p->updated_at)<p class="peq fraco">Atualizada em {{ $p->updated_at->format('d/m/Y') }}</p>@endif</article>
<aside class="cartao sumario">@foreach($menuPaginas as $g => $ms)<h3>{{ Pagina::GRUPOS[$g] }}</h3><ul style="margin-bottom:14px">@foreach($ms as $m)<li><a href="{{ route('pagina', $m->slug) }}" @if($m->slug === $p->slug) aria-current="page" @endif>{{ $m->titulo }}</a></li>@endforeach</ul>@endforeach</aside></div>
@endsection
