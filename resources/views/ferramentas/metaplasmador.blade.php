@extends('layouts.app') @section('titulo', 'Metaplasmador')
@section('content')
<h1>Metaplasmador</h1><p class="intro">Digite uma palavra latina e veja como ela teria evoluído até o português, século a século, se seguisse as leis fonéticas. Comparar com a palavra real mostra o que foi herança regular e o que veio por analogia ou empréstimo.</p>
<form class="cartao" id="metaplasmador" data-regras="{{ asset('regras') }}" data-busca="{{ route('busca') }}"><label for="latim">Palavra em latim</label><input id="latim" value="{{ request('q', 'noctem') }}" style="max-width:420px" autocapitalize="off" spellcheck="false">
<div class="tec" data-alvo="#latim" aria-label="Vogais longas e breves">@foreach(['ā', 'ē', 'ī', 'ō', 'ū', 'ă', 'ĕ', 'ĭ', 'ŏ', 'ŭ', 'æ', 'œ'] as $c)<button type="button">{{ $c }}</button>@endforeach</div>
<p class="peq fraco">Nomes e adjetivos vão no acusativo (<i>noctem</i>, não <i>nox</i>). Marque a penúltima vogal longa (ā) quando for o caso: é ela que decide o acento.</p>
<div class="acoes"><button class="bt">Transformar</button>@foreach(['lūpum', 'ŏculum', 'plēnum', 'fīlium', 'amīcum'] as $x)<button class="bt mini leve" type="button" data-ex="{{ $x }}">{{ $x }}</button>@endforeach</div></form>
<div id="saida" aria-live="polite"></div>
<details class="cartao mais"><summary>Ver e alterar as regras</summary><p style="margin-top:10px">As mudanças valem só para você, nesta página. Formato: <code>origem &gt; destino</code>, aplicadas de cima para baixo.</p>
<div class="rola"><table><tbody><tr><td><code>l# &gt; l</code></td><td>no fim da palavra</td><td><code>#s &gt; es</code></td><td>no começo</td></tr><tr><td><code>'e &gt; i</code></td><td>só em sílaba tônica</td><td><code>ºe &gt; i</code></td><td>só em átona</td></tr><tr><td><code>-e &gt; i</code></td><td>antes da tônica</td><td><code>=e &gt; i</code></td><td>depois da tônica</td></tr><tr><td><code>{V}$t{V} &gt; d</code></td><td>entre vogais ({V} é um conjunto)</td><td><code>$</code></td><td>limite de sílaba</td></tr></tbody></table></div>
<p style="margin-top:12px"><button class="bt mini leve" type="button" id="restaura">Restaurar regras</button></p>
<div class="campos">@foreach(['conjuntos' => 'Conjuntos de sons', 'ortografico-fonetico' => 'Ortografia → pronúncia', 's0' => 'S0: latim vulgar (I a.C.–V)', 's1' => 'S1: ibero-românico (III a.C.–V)', 's2' => 'S2: noroeste peninsular (VI–IX)', 's3' => 'S3: galego-português (X–XIII)', 's4' => 'S4: português antigo (XIV–XVII)', 's5' => 'S5: português moderno (XVIII–XXI)', 'fonetico-ortografico' => 'Pronúncia → ortografia'] as $k => $t)<div class="campo"><label for="r-{{ $k }}">{{ $t }}</label><textarea id="r-{{ $k }}" rows="9" spellcheck="false"></textarea></div>@endforeach</div></details>
<p class="peq fraco">Motor de regras de Marcelo Li Koga; leis fonéticas do NEHiLP.</p>
@endsection
@push('js')<script src="{{ asset('js/metaplasmador.js') }}?v={{ @filemtime(public_path('js/metaplasmador.js')) }}"></script>@endpush
