@extends('layouts.app')
@php use App\Support\{Texto, Etimologia, Corpus}; $nm = fn ($l) => $l->lema;
$grupos = $lema->acepcoes; $inferido = $lema->acepcoes->contains(fn ($a) => $a->confianca === 'media') || $lema->variantes->contains(fn ($v) => in_array($v->confianca, ['media', 'baixa']));
$prim = $ats->first(); @endphp
@section('titulo', $lema->lema)
@section('descricao', \Illuminate\Support\Str::limit($lema->lema.': '.strip_tags((string) ($lema->acepcoes->first(fn ($a) => filled($a->etimologia))?->etimologia)).($lema->data_min ? '. Primeira atestação: '.Texto::data($lema->data_min) : ''), 155))
@section('content')
<div class="lado"><article class="verb"><div class="cartao">
  <div class="tit"><h1>{{ $lema->lema }}</h1>
    <div class="acoes">@can('nivel', 3)<a class="bt mini ouro" href="{{ route('ficha', ['lema' => $lema->id, 'forma' => $lema->lema]) }}">Datar ou acrescentar</a>@endcan
    <button class="bt mini leve" type="button" onclick="print()">Imprimir</button></div></div>
  <p class="taq">@if($lema->data_min)<span class="etq ouro">{{ Texto::data($lema->data_min) }}</span> primeira atestação no corpus (<a href="{{ route('glossario') }}#taq">terminus a quo</a>)@if($lema->data_max && $lema->data_max !== $lema->data_min); última em {{ Texto::data($lema->data_max) }}@endif.
  @else<span class="etq cinza">sem data</span> Ainda não há trecho datado no corpus para esta palavra.@endif
  @if($lema->provisorio) <span class="etq cinza">provisório</span> Tem etimologia, mas a ficha completa ainda não foi feita.@endif</p>
  @if($lema->homonimo)<p class="peq fraco">Há homônimos: a mesma forma pode ter origens diferentes.</p>@endif

  @forelse($lema->acepcoes as $i => $a)
  <section class="acep" id="a{{ $a->id }}">
    <h2><span class="n">{{ $i + 1 }}</span> @if($a->classe_morf)<a class="etq" href="{{ route('busca.avancada', ['classe' => $a->classe_morf]) }}">{{ str_replace(' -', ' de gênero indeterminado', $a->classe_morf) }}</a>@endif
    @if($a->classe_sem)<a class="etq" href="{{ route('busca.avancada', ['semantica' => $a->classe_sem]) }}" title="Classe semântica">{{ $a->classe_sem }}</a>@endif
    @can('nivel', 3)<a class="bt mini leve" href="{{ route('acepcao', $a) }}">Editar</a> <small class="fraco">nº {{ $a->id }}</small>@endcan</h2>
    @if($a->definicao)<p class="def">{!! Texto::html($a->definicao) !!}</p>@endif
    @if($a->etimologia)<div class="etim"><b>Etimologia.</b> {!! Etimologia::exibir($a->etimologia) !!}@if($a->grau) <span class="etq" title="Grau de certeza: 1 certo, 5 impossível">[{{ $a->grau }}]</span>@endif
      @if($a->elementos->count() > 1 || $a->processo)<p class="peq" style="margin:8px 0 0">@if($a->processo)<span class="fraco">{{ $a->processo }}@if($a->origem && $a->origem !== 'português'), {{ $a->origem }}@endif.</span>@endif
      @foreach($a->elementos as $e) @if($e->tipo === 'base' && $e->lema_id)<a class="etq" href="{{ route('verbete', $e->lema_id) }}" title="Palavra de base">{{ $e->elemento }}</a>@elseif($e->tipo === 'sufixo' || $e->tipo === 'prefixo')<a class="etq" href="{{ route('afixos', ['tipo' => $e->tipo, 'afixo' => $e->elemento]) }}" title="{{ ucfirst($e->tipo) }}: ver outras palavras">{{ $e->tipo === 'sufixo' && !str_starts_with($e->elemento, '-') ? '-' : '' }}{{ $e->elemento }}</a>@elseif($e->tipo === 'base')<a class="etq" href="{{ route('busca.avancada', ['elemento' => $e->elemento, 'tipo_elemento' => 'base']) }}" title="{{ $e->lingua }}: ver palavras com o mesmo étimo"><i>{{ $e->elemento }}</i></a>@endif @endforeach</p>@endif</div>@endif
    @foreach($a->ultralemas as $u)<p class="peq">Raiz: <a href="{{ route('ultralema', $u) }}"><b>{{ $u->ultralema }}</b></a> ({{ $u->lingua }})@if($u->origemRemota), de <a href="{{ route('ultralema', $u->origemRemota) }}">{!! Texto::html($u->origemRemota->ultralema) !!}</a> ({{ $u->origemRemota->lingua }})@endif</p>@endforeach
    @if($a->principal)<p class="peq">Mesma origem de <a href="{{ route('verbete', $a->principal->lema_id) }}#a{{ $a->principal_id }}">{{ $a->principal->lema?->lema }}</a>@if(!$a->remissao_certa) (remissão incerta)@endif.</p>@endif
    @if($a->secundarias->isNotEmpty())<p class="peq">Reúne também: @foreach($a->secundarias as $s)<a href="{{ route('verbete', $s->lema_id) }}#a{{ $s->id }}">{{ $s->lema?->lema }}</a>@if(!$loop->last), @endif @endforeach.</p>@endif
    @if($p = $primeiras[$a->id] ?? null) @include('partes.abona', ['at' => $p]) @endif
    @if($a->assinatura || $a->colaborador)<p class="peq fraco">@if($a->colaborador)Ficha de {{ $a->colaborador }}@else Assinatura: {{ $a->assinatura }}@endif.</p>@endif
  </section>
  @empty<p>Este lema ainda não tem acepções registradas.</p>@endforelse
  @if($p = $primeiras[0] ?? null)<section class="acep"><h2>Registro sem acepção definida</h2>@include('partes.abona', ['at' => $p])</section>@endif
</div>

@if($lema->variantes->isNotEmpty())
<section class="cartao"><h2>Formas encontradas nos textos</h2>
<div class="rola"><table><thead><tr><th>Forma</th><th>Flexão</th><th>Desde</th><th>Trechos</th></tr></thead><tbody>
@foreach($lema->variantes->sortBy(fn ($v) => [$v->flexao?->ordem ?? 999, $v->data_min]) as $v)
@php $t = $ats->where('variante_id', $v->id); @endphp
<tr><td><b>{{ $v->forma }}</b>@if($v->flexao?->forma && mb_strtolower($v->flexao->forma) !== mb_strtolower($v->forma))<br><small class="fraco">hoje: {{ $v->flexao->forma }}</small>@endif @if(in_array($v->confianca, ['media', 'baixa']))<br><span class="etq {{ $v->confianca === 'baixa' ? 'laranja' : 'cinza' }}" title="O vínculo entre esta forma e o lema foi refeito por comparação automática">vínculo {{ $v->confianca === 'baixa' ? 'a conferir' : 'inferido' }}</span>@endif</td>
<td>{{ $v->flexao?->classificacao ?: '—' }}</td><td>{{ Texto::data($v->data_min) }}</td>
<td>@if($t->isNotEmpty())<details><summary>{{ $t->count() }} {{ $t->count() === 1 ? 'trecho' : 'trechos' }}</summary>@foreach($t as $at) @include('partes.abona') @endforeach</details>@endif @can('nivel', 3)<a class="peq" href="{{ route('variante', $v) }}">Corrigir</a>@endcan</td></tr>
@endforeach</tbody></table></div></section>
@endif

@if($derivados->isNotEmpty())<section class="cartao"><h2>Palavras formadas a partir de {{ $lema->lema }}</h2><ul class="nuvem">@foreach($derivados as $d)<li><a class="etq" href="{{ route('verbete', $d) }}">{{ $d->lema }}@if($d->data_min) · {{ substr($d->data_min, 0, 4) }}@endif</a></li>@endforeach</ul></section>@endif
@if($cognatos->isNotEmpty())<section class="cartao"><h2>Outras palavras de {{ $etimo->origem }} <i>{{ $etimo->etimo }}</i></h2><ul class="nuvem">@foreach($cognatos as $d)<li><a class="etq" href="{{ route('verbete', $d) }}">{{ $d->lema }}@if($d->data_min) · {{ substr($d->data_min, 0, 4) }}@endif</a></li>@endforeach</ul></section>@endif
<nav class="viz peq" aria-label="Verbetes vizinhos"><span>@if($ant)← <a href="{{ route('verbete', $ant) }}">{{ $ant->lema }}</a>@endif</span><span>@if($prox)<a href="{{ route('verbete', $prox) }}">{{ $prox->lema }}</a> →@endif</span></nav>
</article>

<aside>
  <div class="naoimp" style="margin-bottom:18px"><form class="busca" action="{{ route('busca') }}"><div class="ac" style="flex:1;display:flex;min-width:0"><input name="q" placeholder="Outra palavra" aria-label="Outra palavra" data-sug="{{ route('sugestoes') }}" data-ir></div><button style="padding:0 14px">Buscar</button></form></div>
  @if($grafico && array_sum($grafico['series'][0]['abs']) > 0)
  <div class="cartao"><h3>Frequência no corpus</h3>
  <div class="graf" data-g="{{ json_encode(['tipo' => 'coluna', 'alt' => 190, 'titulo' => 'Frequência de '.$lema->lema.' por período', 'x' => $grafico['periodos'], 'rot' => array_map(fn ($p) => $p.'–'.($p + 49), $grafico['periodos']), 'un' => 'por 10 mil palavras', 'series' => [['nome' => $lema->lema, 'v' => $grafico['series'][0]['rel'], 'abs' => $grafico['series'][0]['abs']]]]) }}"></div>
  <p class="peq fraco">Por 10 mil palavras, a cada 50 anos, somando as grafias acima. <a href="{{ route('ngram', ['q' => '@'.$lema->lema]) }}">Abrir no N-Gram</a></p></div>@endif
  <div class="cartao"><h3>Explorar</h3><ul style="padding-left:18px">
    <li><a href="{{ route('concordanciador', ['q' => '@'.$lema->lema]) }}">Ver todas as ocorrências em contexto</a></li><li><a href="{{ route('ortografia', ['lema' => $lema->lema]) }}">Ver todas as flexões</a></li>
    <li><a href="{{ route('verbete.json', $lema) }}">Dados em JSON</a></li>@can('nivel', 3)<li><a href="{{ route('historico', ['lema' => $lema->id]) }}">Histórico desta palavra</a></li>@endcan</ul></div>
  <div class="cartao"><h3>Como citar</h3><p class="peq" id="cita">{{ mb_strtoupper($lema->lema) }}. In: NEHiLP. <b>DELPo</b>: Dicionário Etimológico da Língua Portuguesa. São Paulo: Universidade de São Paulo. Disponível em: {{ route('verbete', $lema) }}. Acesso em: {{ now()->format('d/m/Y') }}.</p><button class="bt mini leve" type="button" data-copia="#cita">Copiar</button></div>
  @if($inferido)<details class="dica naoimp"><summary>O que é “vínculo inferido”?</summary><p>Parte das ligações entre forma, flexão e significado se perdeu no banco do sistema antigo e foi refeita por comparação automática. O trecho e a data são originais; o que pode precisar de conferência é a qual palavra ou acepção a forma pertence.</p></details>@endif
  @can('nivel', 3)<details class="cartao mais naoimp"><summary>Editar o lema</summary><form method="post" action="{{ route('lema.atualizar', $lema) }}" style="margin-top:12px">@csrf @method('put')<label for="nl">Grafia do lema</label><input id="nl" name="lema" value="{{ $lema->lema }}" required><p style="margin-top:10px"><button class="bt mini">Renomear</button></p></form>
  @can('nivel', 4)@if($lema->variantes->isEmpty())<form method="post" action="{{ route('lema.excluir', $lema) }}" data-confirma="Excluir o lema e suas acepções?">@csrf @method('delete')<button class="bt mini perigo">Excluir lema</button></form>@endif @endcan</details>@endcan
</aside></div>
@endsection
