@extends('layouts.app') @section('titulo', 'Histórico') @php use App\Models\Historico; use Illuminate\Support\Str; $c = fn ($v) => Str::limit(strip_tags((string) $v), 160); @endphp
@section('content')
<h1>Histórico</h1><p class="intro">Tudo o que foi inserido, alterado ou apagado, com quem fez e quando. Contagens e datas que o sistema recalcula sozinho não entram.@if($lema) Mostrando só a palavra <a href="{{ route('verbete', $lema) }}">{{ $lema->lema }}</a>. <a href="{{ route('historico') }}">Ver tudo</a>@endif</p>
<form class="cartao"><div class="campos">
@if($lema)<input type="hidden" name="lema" value="{{ $lema->id }}">@endif
<div class="campo"><label for="q">Nome do registro</label><input id="q" name="q" value="{{ request('q') }}" placeholder="palavra, obra, autor"></div>
<div class="campo"><label for="acao">O que foi feito</label><select id="acao" name="acao"><option value="">Tudo</option>@foreach(Historico::ACOES as $k => $t)<option value="{{ $k }}" @selected(request('acao') === $k)>{{ $t }}</option>@endforeach</select></div>
<div class="campo"><label for="tipo">Em quê</label><select id="tipo" name="tipo"><option value="">Tudo</option>@foreach(Historico::TIPOS as $k => $t)@if($k !== 'usuario' || $admin)<option value="{{ $k }}" @selected(request('tipo') === $k)>{{ $t }}</option>@endif @endforeach</select></div>
<div class="campo"><label for="autor">Quem</label><select id="autor" name="autor"><option value="">Todas as pessoas</option>@foreach($autores as $a)<option @selected(request('autor') === $a)>{{ $a }}</option>@endforeach</select></div>
<div class="campo"><label for="de">De</label><input id="de" name="de" value="{{ request('de') }}" placeholder="01/03/2027"></div><div class="campo"><label for="ate">Até</label><input id="ate" name="ate" value="{{ request('ate') }}" placeholder="31/03/2027"></div></div>
<button class="bt">Filtrar</button></form>
<div class="cartao rola"><p class="fraco">{{ number_format($hs->total(), 0, ',', '.') }} {{ $hs->total() === 1 ? 'registro' : 'registros' }}</p>
@if($hs->isNotEmpty())<table><thead><tr><th>Quando</th><th>Quem</th><th>O quê</th><th>Mudança</th></tr></thead><tbody>@foreach($hs as $h) @php $cs = $h->campos(); $u = $h->url(); @endphp<tr>
<td style="white-space:nowrap">{{ $h->created_at->format('d/m/Y') }}<br><span class="fraco peq">{{ $h->created_at->format('H:i') }}</span></td><td>{{ $h->autor }}</td>
<td><span class="etq {{ ['inseriu' => 'verde', 'alterou' => 'ouro', 'apagou' => 'vermelho'][$h->acao] }}">{{ Historico::ACOES[$h->acao] }}</span> {{ Historico::TIPOS[$h->tipo] ?? $h->tipo }}<br>@if($u)<a href="{{ $u }}">{{ $h->titulo }}</a>@else<b>{{ $h->titulo }}</b>@endif</td>
<td class="peq" style="overflow-wrap:anywhere">@foreach(array_slice($cs, 0, 4) as [$k, $a, $d]) @php [$ini, $x, $y, $fim] = mb_strlen($a.$d) > 160 ? Historico::diferenca($a, $d) : ['', $a, $d, '']; @endphp<div><span class="fraco">{{ $k }}:</span> @if(trim(strip_tags($ini)) !== '')<span class="fraco">…{{ mb_substr(strip_tags($ini), -40) }}</span>@endif @if(filled($x))<del>{{ $c($x) }}</del> @endif @if(filled($y))<ins>{{ $c($y) }}</ins>@endif @if(trim(strip_tags($fim)) !== '')<span class="fraco">{{ mb_substr(strip_tags($fim), 0, 40) }}…</span>@endif</div>@endforeach <a href="{{ route('historico.ver', $h) }}">Ver completo</a></td></tr>@endforeach</tbody></table>
@else<p>Nada registrado{{ request()->hasAny(['q', 'acao', 'tipo', 'autor', 'de', 'ate', 'lema']) ? ' com este filtro' : ' ainda. O histórico começa a contar a partir da primeira mudança feita neste sistema' }}.</p>@endif</div>{{ $hs->links() }}
@endsection
