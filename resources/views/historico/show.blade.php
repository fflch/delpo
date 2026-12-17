@extends('layouts.app') @section('titulo', 'Histórico: '.$h->titulo) @php use App\Models\Historico; $u = $h->url(); @endphp
@section('content')
<p><a href="{{ route('historico') }}">Histórico</a></p><h1>{{ $h->titulo }}</h1>
<p class="intro">{{ $h->autor }} {{ mb_strtolower(Historico::ACOES[$h->acao]) }} em {{ $h->created_at->format('d/m/Y \à\s H:i') }}. Tipo: {{ Historico::TIPOS[$h->tipo] ?? $h->tipo }}.@if($u) <a href="{{ $u }}">Ver como está hoje</a>@endif</p>
<div class="cartao rola"><table><thead><tr><th>Campo</th>@if($h->antes)<th>{{ $h->acao === 'apagou' ? 'O que havia' : 'Antes' }}</th>@endif @if($h->depois)<th>{{ $h->acao === 'inseriu' ? 'Inserido' : 'Depois' }}</th>@endif</tr></thead><tbody>@foreach($h->campos() as [$k, $a, $d]) @php [$ini, $x, $y, $fim] = Historico::diferenca($a, $d); @endphp<tr><td>{{ $k }}</td>@if($h->antes)<td style="white-space:pre-line;overflow-wrap:anywhere">@if($a === null)—@else{{ $ini }}<del>{{ $x }}</del>{{ $fim }}@endif</td>@endif @if($h->depois)<td style="white-space:pre-line;overflow-wrap:anywhere">@if($d === null)—@else{{ $ini }}<ins>{{ $y }}</ins>{{ $fim }}@endif</td>@endif</tr>@endforeach</tbody></table></div>
@endsection
