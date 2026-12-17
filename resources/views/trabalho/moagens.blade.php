@extends('layouts.app') @section('titulo', 'Moagens')
@section('content')
<h1>Moagens</h1><p class="intro">Cada obra do corpus passou pelo Moedor, que separou as palavras por categoria: possíveis retrodatações, palavras sem data, não reconhecidas e assim por diante.</p>
<form class="cartao acoes"><input name="q" value="{{ $q }}" placeholder="Título da obra" aria-label="Título da obra" style="max-width:340px"><button class="bt">Procurar</button></form>
<div class="cartao rola"><table><thead><tr><th>Obra</th><th>Data do texto</th><th>Moída em</th><th>Por</th><th class="num">Itens</th><th class="num">Pendentes</th></tr></thead><tbody>@foreach($ms as $m)<tr><td><a href="{{ route('moagem', $m) }}">{{ $m->obra->titulo }}</a></td><td>{{ $m->obra->dataExibida() }}</td><td>{{ $m->created_at?->format('d/m/Y') }}</td><td>{{ $m->colaborador }}</td><td class="num">{{ $m->itens_count }}</td><td class="num">{{ $m->pendentes }}</td></tr>@endforeach</tbody></table></div>{{ $ms->links() }}
@endsection
