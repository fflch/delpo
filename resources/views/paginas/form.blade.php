@extends('layouts.app') @section('titulo', $p->exists ? 'Editar página' : 'Nova página') @php use App\Models\Pagina; @endphp
@section('content')
<p><a href="{{ route('paginas') }}">Páginas do site</a></p>
<h1>{{ $p->exists ? 'Editar página' : 'Nova página' }}</h1>
@if($versao)<p class="aviso">Você está vendo a versão de {{ $versao->created_at?->format('d/m/Y H:i') ?? 'data desconhecida' }}. Clique em Gravar para voltar a ela.</p>@endif
<form method="post" action="{{ $p->exists ? route('paginas.atualizar', $p) : route('paginas.gravar') }}" data-pagina>@csrf @if($p->exists) @method('put') @endif
<div class="cartao">
<div class="campo" style="margin-bottom:16px"><label for="titulo">Título *</label><input id="titulo" name="titulo" maxlength="150" required value="{{ old('titulo', $p->titulo) }}" @if(!$p->exists) autofocus @endif></div>
<div class="campo"><label for="texto">Texto</label><textarea id="texto" name="conteudo" rows="20" data-editor="Texto">{{ old('conteudo', $p->conteudo) }}</textarea><small>Pode colar do Word ou de outro site: o sistema mantém títulos, negrito, listas, tabelas e links, e descarta o resto.</small></div>
</div>
<details class="cartao mais" @if(filled(old('conteudo_en', $p->conteudo_en))) open @endif><summary>Versão em inglês (opcional)</summary><div class="campo" style="margin-top:12px"><label for="conteudo_en">Texto em inglês</label><textarea id="conteudo_en" name="conteudo_en" rows="14" lang="en" data-editor="Texto em inglês">{{ old('conteudo_en', $p->conteudo_en) }}</textarea></div></details>
<div class="cartao"><div class="campos">
<div class="campo"><label for="grupo">Grupo no menu</label><select id="grupo" name="grupo">@foreach(Pagina::GRUPOS as $k => $t)<option value="{{ $k }}" @selected(old('grupo', $p->grupo) === $k)>{{ $t }}</option>@endforeach</select></div>
<div class="campo"><label for="slug">Endereço</label><input id="slug" name="slug" maxlength="60" value="{{ old('slug', $p->slug) }}" placeholder="feito a partir do título"><small>{{ url('sobre') }}/…@if($p->exists) Mudar quebra links já divulgados.@endif</small></div></div>
<label class="marc"><input type="checkbox" name="publicada" value="1" @checked(old('titulo') !== null ? old('publicada') : $p->publicada)> Publicada<small class="fraco">(desmarcada, fica como rascunho)</small></label></div>
<p class="acoes"><button class="bt">Gravar</button> <a href="{{ $p->exists ? route('pagina', $p->getOriginal('slug')) : route('paginas') }}">Cancelar</a></p></form>
@if($p->exists)
@if($p->versoes->isNotEmpty())<details class="cartao mais"><summary>Versões anteriores ({{ $p->versoes->count() }})</summary><ul style="margin-top:10px">@foreach($p->versoes as $v)<li><a href="{{ route('paginas.editar', [$p, 'versao' => $v->id]) }}">{{ $v->created_at?->format('d/m/Y H:i') ?? 'Sem data' }}</a> {{ $v->titulo }}@if($v->autor), por {{ $v->autor }}@endif</li>@endforeach</ul></details>@endif
<form method="post" action="{{ route('paginas.excluir', $p) }}" data-confirma="Excluir esta página e suas versões? Não dá para desfazer. Para só tirar do ar, desmarque “Publicada”.">@csrf @method('delete')<button class="bt mini perigo">Excluir página</button></form>@endif
@endsection
@push('js')<script src="{{ asset('js/editor.js') }}?v={{ @filemtime(public_path('js/editor.js')) }}"></script>@endpush
