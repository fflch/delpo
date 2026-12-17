@extends('layouts.app') @section('titulo', $t['titulo'])
@section('content')
<p><a href="{{ route('trabalho') }}">Área de trabalho</a></p><div class="tit"><h1>{{ $t['titulo'] }}</h1><a class="bt ouro" href="{{ route('cadastro.novo', $tipo) }}">Novo registro</a></div><p class="intro">{{ $t['ajuda'] }}</p>
<form class="acoes" style="margin-bottom:16px"><input name="q" value="{{ $q }}" placeholder="Procurar" aria-label="Procurar" style="max-width:300px"><button class="bt leve">Procurar</button></form>
<div class="cartao rola"><table><thead><tr>@foreach($t['colunas'] as $c)<th>{{ $t['campos'][$c][0] ?? ['n_atestacoes' => 'No corpus', 'n_acepcoes' => 'Acepções'][$c] ?? $c }}</th>@endforeach<th></th></tr></thead><tbody>@forelse($ls as $o)<tr>@foreach($t['colunas'] as $c)<td>@php $x = $o->$c; @endphp {{ \Illuminate\Support\Str::limit(strip_tags((string) $x), 120) }}</td>@endforeach<td><a href="{{ route('cadastro.editar', [$tipo, $o->id]) }}">Editar</a></td></tr>@empty<tr><td colspan="9">Nada encontrado.</td></tr>@endforelse</tbody></table></div>{{ $ls->links() }}
@endsection
