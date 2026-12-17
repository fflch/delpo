@extends('layouts.app') @section('titulo', 'Páginas do site') @php use App\Models\Pagina; @endphp
@section('content')
<p><a href="{{ route('trabalho') }}">Área de trabalho</a></p>
<div class="tit"><h1>Páginas do site</h1><a class="bt" href="{{ route('paginas.criar') }}">Nova página</a></div>
<p class="intro">O menu Sobre segue esta lista e esta ordem. Páginas em rascunho só aparecem para moderadores.</p>
@foreach(Pagina::GRUPOS as $g => $t) @php $ps = $grupos->get($g, collect()); @endphp
<section class="cartao rola"><div class="tit"><h2>{{ $t }}</h2><a class="bt mini leve" href="{{ route('paginas.criar', ['grupo' => $g]) }}">Nova em {{ $t }}</a></div>
<table><tbody>@forelse($ps as $p)<tr id="p{{ $p->id }}">
<td style="width:90px;white-space:nowrap"><form method="post" action="{{ route('paginas.mover', $p) }}">@csrf<button class="bt mini leve" name="para" value="cima" aria-label="Subir {{ $p->titulo }}" title="Subir" @disabled($loop->first)>↑</button> <button class="bt mini leve" name="para" value="baixo" aria-label="Descer {{ $p->titulo }}" title="Descer" @disabled($loop->last)>↓</button></form></td>
<td><a href="{{ route('pagina', $p->slug) }}">{{ $p->titulo }}</a> @if(!$p->publicada)<span class="etq laranja">rascunho</span>@endif @if($p->conteudo_en)<span class="etq cinza">tem inglês</span>@endif</td>
<td class="fraco peq">{{ $p->updated_at?->format('d/m/Y') }}@if($p->atualizado_por), {{ $p->atualizado_por }}@endif</td>
<td class="num"><a class="bt mini" href="{{ route('paginas.editar', $p) }}">Editar</a></td></tr>
@empty<tr><td>Nenhuma página neste grupo.</td></tr>@endforelse</tbody></table></section>@endforeach
@endsection
