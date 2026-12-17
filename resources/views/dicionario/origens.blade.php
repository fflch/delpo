@extends('layouts.app') @section('titulo', 'Origens')
@php use App\Support\Texto; $f = fn ($x) => number_format($x, 0, ',', '.'); $est = array_diff_key($origens, ['português' => 1]); $mx = max([1, ...array_values(array_slice($est, 0, 14))]); $mp = max([1, ...array_values($processos)]); @endphp
@section('content')
<h1>De onde vieram as palavras</h1>
<p class="intro">As etimologias do DELPo usam uma notação regular (“der de”, “lat”, “voc comp”…). O sistema lê essa notação e conta as línguas e os processos. Clique para ver as palavras.</p>
<div class="grade dois">
<section class="cartao"><h2>Línguas de origem</h2><div class="hb">@foreach(array_slice($est, 0, 14) as $o => $n)<a href="{{ route('busca.avancada', ['origem' => $o]) }}">{{ $o }}</a><i style="width:{{ max(.5, $n / $mx * 100) }}%"></i><span>{{ $f($n) }}</span>@endforeach</div>
<p class="peq fraco" style="margin-top:12px">Fora {{ $f($origens['português'] ?? 0) }} etimologias formadas dentro do próprio português.</p>
<details class="mais"><summary>Todas as {{ count($est) }} línguas</summary><ul class="nuvem" style="margin-top:10px">@foreach($est as $o => $n)<li><a class="etq" href="{{ route('busca.avancada', ['origem' => $o]) }}">{{ $o }} {{ $f($n) }}</a></li>@endforeach</ul></details></section>
<section class="cartao"><h2>Processos de formação</h2><div class="hb">@foreach($processos as $o => $n)<a href="{{ route('busca.avancada', ['processo' => $o]) }}">{{ $o }}</a><i style="width:{{ max(.5, $n / $mp * 100) }}%"></i><span>{{ $f($n) }}</span>@endforeach</div>
<p class="peq fraco" style="margin-top:12px"><b>Étimo direto</b>: palavra herdada ou tomada de outra língua sem afixo português. <b>Derivação</b>: base + afixo. <b>Composição</b>: duas ou mais bases.</p></section></div>
@if($seculos)
@php $ss = collect($seculos)->pluck('s')->unique()->sort()->values(); $tot = collect($seculos)->groupBy('origem')->map->sum('n')->sortDesc()->take(10); @endphp
<section class="cartao"><h2>Étimos estrangeiros por século da primeira atestação</h2><div class="rola"><table><thead><tr><th>Língua</th>@foreach($ss as $s)<th class="num">séc. {{ Texto::seculo((int) $s * 100 + 1) }}</th>@endforeach<th class="num">Total</th></tr></thead><tbody>
@foreach($tot as $o => $t)<tr><td><a href="{{ route('busca.avancada', ['origem' => $o, 'processo' => 'Étimo direto', 'situacao' => 'atestado', 'ordem' => 'data']) }}">{{ $o }}</a></td>@foreach($ss as $s)<td class="num">{{ collect($seculos)->where('origem', $o)->where('s', $s)->sum('n') ? $f(collect($seculos)->where('origem', $o)->where('s', $s)->sum('n')) : '–' }}</td>@endforeach<td class="num"><b>{{ $f($t) }}</b></td></tr>@endforeach</tbody></table></div>
<p class="peq fraco">Só palavras datadas. Os séculos com mais textos no corpus têm, por isso, mais estreias.</p></section>@endif
<section class="cartao"><h2>Raízes (ultralemas)</h2><p>O ultralema é a raiz comum a várias palavras. Com asterisco, é forma reconstruída: ninguém a deixou escrita. São poucas porque esta parte do projeto estava no começo.</p>
<div class="rola"><table><thead><tr><th>Raiz</th><th>Língua</th><th>Vem de</th><th class="num">Palavras</th></tr></thead><tbody>@foreach($ultralemas as $u)<tr><td><a href="{{ route('ultralema', $u) }}">{!! Texto::html($u->ultralema) !!}</a></td><td>{{ $u->lingua }}</td><td>{!! $u->origemRemota ? Texto::html($u->origemRemota->ultralema) : '—' !!}</td><td class="num">{{ $u->acepcoes_count }}</td></tr>@endforeach</tbody></table></div>
@can('nivel', 3)<p style="margin-top:12px"><a class="bt mini" href="{{ route('cadastro', 'origens') }}">Cadastrar e editar raízes</a></p>@endcan</section>
@endsection
