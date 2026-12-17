@extends('layouts.app') @section('titulo', 'Abreviaturas')
@section('content')
<h1>Abreviaturas</h1><p class="intro">Escribas e impressores abreviavam muito. Procure pela forma abreviada ou pelo significado. As que aparecem no corpus trazem o trecho original.</p>
<form class="cartao acoes"><input name="q" value="{{ $q }}" placeholder="sr, excelentíssimo" aria-label="Abreviatura ou significado" style="max-width:340px"><label class="marc"><input type="checkbox" name="corpus" value="1" @checked(request()->boolean('corpus'))> Só as encontradas no corpus</label><button class="bt">Procurar</button>@can('nivel', 3)<a class="bt leve" href="{{ route('cadastro', 'abreviaturas') }}">Editar lista</a>@endcan</form>
<div class="cartao rola"><table><thead><tr><th>Abreviatura</th><th>Significado</th><th>No corpus</th></tr></thead><tbody>
@forelse($hs as $h)<tr><td><b>{{ $h->abreviatura }}</b></td><td>{{ $h->desdobramento ?: 'a identificar' }}@if($h->nota)<br><small class="fraco">{{ $h->nota }}</small>@endif</td><td>@if($h->atestacoes->isNotEmpty())<details><summary>{{ $h->atestacoes->count() }} {{ $h->atestacoes->count() === 1 ? 'trecho' : 'trechos' }}</summary>@foreach($h->atestacoes as $at)@include('partes.abona')@endforeach</details>@else<span class="fraco">–</span>@endif</td></tr>@empty<tr><td colspan="3">Nenhuma abreviatura encontrada.</td></tr>@endforelse
</tbody></table></div>{{ $hs->links() }}
@endsection
