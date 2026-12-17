@extends('layouts.app') @section('titulo', 'Moedor') @php use App\Services\Moedor; use App\Support\{Corpus, Texto}; @endphp
@section('content')
<h1>Moedor</h1>
<p class="intro">Cole um texto e diga de quando ele é. O Moedor compara cada palavra com a primeira data conhecida no DELPo e aponta as que podem ser mais antigas do que se sabia (retrodatações), as que nunca foram datadas e as que não estão no dicionário. Nada do que você colar é gravado.</p>
<form class="cartao" method="post" action="{{ route('moedor.moer') }}" enctype="multipart/form-data">@csrf
<div class="campo" style="margin-bottom:14px"><label for="texto">Texto</label><textarea id="texto" name="texto" rows="8">{{ old('texto', $texto ?? '') }}</textarea></div>
<div class="campos"><div class="campo"><label for="data">Data do texto</label><input id="data" name="data" required value="{{ old('data', $dataTxt ?? '') }}" placeholder="1712"><small>Ano, mês/ano ou dia/mês/ano</small></div>
<div class="campo"><label for="arquivo">Ou envie um arquivo .txt</label><input type="file" id="arquivo" name="arquivo" accept=".txt,text/plain"><small>Até 1 MB</small></div></div>
<div class="acoes"><button class="bt">Moer texto</button></div></form>
<details class="dica"><summary>Como preparar o texto para um resultado melhor</summary><p>Estas marcas evitam enganos. Use só onde precisar:</p>@include('partes.marcas')</details>
@isset($res)
@php $g = collect($res['itens'])->groupBy(fn ($i) => Moedor::CLASSES[$i['classe']][2]); @endphp
<section class="cartao" id="resultado"><h2>Resultado</h2><p>{{ number_format($res['total'], 0, ',', '.') }} palavras, {{ number_format($res['formas'], 0, ',', '.') }} formas diferentes, texto de {{ Texto::data($data) }}.</p>
<ul class="nuvem">@foreach(Moedor::GRUPOS as $k => $t)@if(isset($g[$k]))<li><a class="etq {{ $k === 'retro' ? 'ouro' : '' }}" href="#g-{{ $k }}">{{ $t }}: {{ count($g[$k]) }}</a></li>@endif @endforeach</ul></section>
@foreach(Moedor::GRUPOS as $k => $t) @continue(!isset($g[$k]))
<details class="cartao mais" id="g-{{ $k }}" @if(in_array($k, ['retro', 'semdata', 'desconhecida'])) open @endif><summary><b>{{ $t }}</b> ({{ count($g[$k]) }})</summary>
@foreach($g[$k]->groupBy('classe') as $c => $its)<h3 style="margin-top:16px">{{ Moedor::CLASSES[$c][0] }}</h3><p class="peq fraco">{{ Moedor::CLASSES[$c][1] }}</p>
<div class="rola"><table><thead><tr><th>Forma</th><th>Lema</th><th>Data conhecida</th><th>Onde aparece</th></tr></thead><tbody>@foreach($its->take(400) as $i)<tr><td><b>{{ $i['forma'] }}</b> @if($i['n'] > 1)<small class="fraco">{{ $i['n'] }}×</small>@endif</td>
<td>@foreach($i['lemas'] as $x => $l)@if(isset($i['ids'][$x]))<a href="{{ route('verbete', $i['ids'][$x]) }}">{{ $l }}</a>@else{{ $l }}@endif @if(!$loop->last), @endif @endforeach</td><td>{{ $i['taq'] ? Texto::data($i['taq']) : '—' }}</td>
<td class="peq">{!! Corpus::exibir($cs[array_key_first($i['ctx'])]['conteudo'], $i['forma']) !!}</td></tr>@endforeach</tbody></table></div>@endforeach</details>
@endforeach @endisset
@endsection
