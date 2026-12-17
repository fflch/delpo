{{-- lista de resultados --}}
@php use App\Support\{Texto, Etimologia}; @endphp
<ul class="res">
@foreach($ls as $l)
  @php $a = $l->acepcoes->first(fn ($x) => filled($x->definicao)) ?? $l->acepcoes->first(); $e = $l->acepcoes->first(fn ($x) => filled($x->etimologia)); @endphp
  <li>
    <a class="l" href="{{ route('verbete', $l) }}">{{ $l->lema }}</a>
    @if($l->data_min)<span class="etq ouro" title="Primeira atestação no corpus">{{ Texto::data($l->data_min) }}</span>@endif
    @if($l->provisorio)<span class="etq cinza" title="Tem etimologia, mas ainda não tem ficha nem atestação">provisório</span>@endif
    @if($a?->classe_morf)<span class="fraco peq">{{ $a->classe_morf }}</span>@endif
    @if($l->acepcoes->count() > 1)<span class="fraco peq">· {{ $l->acepcoes->count() }} acepções</span>@endif
    <div class="fraco">@if($a?->definicao){{ \Illuminate\Support\Str::limit(strip_tags($a->definicao), 180) }} @endif @if($e)<span class="peq">{!! Etimologia::exibir(\Illuminate\Support\Str::limit(strip_tags($e->etimologia), 160)) !!}</span>@endif</div>
  </li>
@endforeach
</ul>
