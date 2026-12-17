@extends('layouts.app') @section('titulo', 'Área de trabalho') @php $f = fn ($x) => number_format($x, 0, ',', '.'); $nv = auth()->user()->nivel(); @endphp
@section('content')
<h1>Área de trabalho</h1><p class="intro">Seu nível é {{ auth()->user()->nomeNivel() }}. Primeira vez aqui? Leia <a href="{{ route('ajuda') }}#cadastrar">como cadastrar</a>.</p>
<div class="grade" style="margin-bottom:24px">
<a class="ferr" href="{{ route('obra.criar') }}"><b>Nova obra</b><span>Inserir um texto no corpus e passar no Moedor</span></a>
<a class="ferr" href="{{ route('ficha') }}"><b>Nova ficha</b><span>Datar uma palavra, com lema, significado e flexão</span></a>
<a class="ferr" href="{{ route('moagens') }}"><b>Moagens</b><span>Continuar o trabalho nas obras já moídas</span></a>
<a class="ferr" href="{{ route('pendencias') }}"><b>Pendências</b><span>{{ $f(array_sum($n)) }} vínculos da migração para conferir</span></a></div>
<div class="grade dois"><section class="cartao"><h2>Cadastros</h2><ul>
@foreach(['origens' => 'Origens (ultralemas)', 'abreviaturas' => 'Abreviaturas', 'autores' => 'Autores', 'editoras' => 'Editoras'] as $k => $t)<li><a href="{{ route('cadastro', $k) }}">{{ $t }}</a></li>@endforeach
@if($nv >= 4) @foreach(['semanticas' => 'Classes semânticas', 'generos' => 'Gêneros textuais', 'listas' => 'Listas do Moedor'] as $k => $t)<li><a href="{{ route('cadastro', $k) }}">{{ $t }}</a></li>@endforeach @endif
@if($nv >= 4)<li><a href="{{ route('paginas') }}">Páginas do site</a></li>@endif
@if($nv >= 5)<li><a href="{{ route('usuarios') }}">Usuários e níveis</a></li><li>Exportar em planilha: <a href="{{ route('exportar', 'lemas') }}">dicionário</a>, <a href="{{ route('exportar', 'atestacoes') }}">atestações</a>, <a href="{{ route('exportar', 'obras') }}">obras</a></li>@endif<li><a href="{{ route('historico') }}">Histórico de mudanças</a></li></ul></section>
<section class="cartao"><h2>Últimas moagens</h2><ul>@forelse($moagens as $m)<li><a href="{{ route('moagem', $m) }}">{{ $m->obra->titulo }}</a> <span class="fraco peq">{{ $f($m->pendentes) }} pendentes</span></li>@empty<li>Nenhuma ainda.</li>@endforelse</ul></section></div>
<section class="cartao rola"><h2>Últimas datações</h2><table><tbody>@foreach($ultimas as $a)<tr><td><b>{{ $a->forma }}</b></td><td>@if($a->variante?->lema)<a href="{{ route('verbete', $a->variante->lema) }}">{{ $a->variante->lema->lema }}</a>@endif</td><td>{{ $a->obra->titulo }}</td><td>{{ $a->colaborador }}</td><td>{{ $a->registrada_em->format('d/m/Y') }}</td></tr>@endforeach</tbody></table></section>
@endsection
