<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@hasSection('titulo')@yield('titulo') · DELPo @else DELPo · Dicionário Etimológico da Língua Portuguesa @endif</title>
<meta name="description" content="@yield('descricao', 'Etimologia, datação e história das palavras do português. Dicionário do NEHiLP, Universidade de São Paulo.')">
<link rel="icon" href="{{ asset('favicon.ico') }}">
<link rel="stylesheet" href="{{ asset('css/delpo.css') }}?v={{ @filemtime(public_path('css/delpo.css')) }}">
</head>
<body>
<a class="pular" href="#conteudo">Ir para o conteúdo</a>
<header class="topo"><div class="caixa">
  <a class="marca-site" href="{{ route('inicio') }}"><img src="{{ asset('img/delpo_logo.png') }}" alt="" width="104" height="105"><span><b>DELPo <i>:</i><br>Dicionário Etimológico da Língua Portuguesa</b><small>Universidade de São Paulo</small></span></a>
</div></header>
<nav class="barra" aria-label="Principal"><div class="caixa">
  <button class="hamb" type="button" aria-expanded="false">Menu</button>
  <ul class="menu">
    <li><button class="abre" type="button" aria-expanded="false">Dicionário</button><ul class="sub">
      <li><a href="{{ route('busca.avancada') }}">Busca avançada<small>Por definição, classe, origem, data, afixo…</small></a></li>
      <li><a href="{{ route('indice') }}">Índice alfabético<small>Folhear de A a Z</small></a></li>
      <li><a href="{{ route('origens') }}">Origens<small>De que línguas e processos vieram as palavras</small></a></li>
      <li><a href="{{ route('afixos') }}">Prefixos e sufixos<small>Palavras formadas por cada um</small></a></li>
      <li><a href="{{ route('classes') }}">Classes semânticas<small>Palavras por campo de significado</small></a></li>
      <li><a href="{{ route('abreviaturas') }}">Abreviaturas<small>Formas abreviadas dos textos antigos</small></a></li>
      <li><a href="{{ route('estatisticas') }}">Estatísticas<small>O dicionário e o corpus em números</small></a></li>
    </ul></li>
    <li><button class="abre" type="button" aria-expanded="false">Corpus</button><ul class="sub">
      <li><a href="{{ route('obras') }}">Obras<small>Textos de 1555 a 2016</small></a></li>
      <li><a href="{{ route('concordanciador') }}">Concordanciador<small>Toda ocorrência de uma palavra, em contexto</small></a></li>
      <li><a href="{{ route('ngram') }}">N-Gram<small>Frequência de palavras ao longo do tempo</small></a></li>
      <li><a href="{{ route('moagens') }}">Moagens<small>Análise de cada obra do corpus</small></a></li>
    </ul></li>
    <li><button class="abre" type="button" aria-expanded="false">Ferramentas</button><ul class="sub">
      <li><a href="{{ route('moedor') }}">Moedor<small>Analise um texto seu e ache retrodatações</small></a></li>
      <li><a href="{{ route('metaplasmador') }}">Metaplasmador<small>Do latim ao português pelas leis fonéticas</small></a></li>
      <li><a href="{{ route('ortografia') }}">Grafia antiga e flexões<small>Atualize a grafia e veja as flexões</small></a></li>
    </ul></li>
    <li><button class="abre" type="button" aria-expanded="false">Sobre</button><ul class="sub">
      @foreach($menuPaginas->get('sobre', []) as $m)<li><a href="{{ route('pagina', $m->slug) }}">{{ $m->titulo }}</a></li>@endforeach
      @foreach($menuPaginas->except('sobre') as $g => $ms)<li><a href="{{ route('pagina', $ms->first()->slug) }}">{{ \App\Models\Pagina::GRUPOS[$g] }}<small>{{ $ms->take(3)->pluck('titulo')->join(', ') }}{{ $ms->count() > 3 ? '…' : '' }}</small></a></li>@endforeach
      <li><a href="{{ route('glossario') }}">Glossário</a></li>
    </ul></li>
    <li><a href="{{ route('ajuda') }}">Ajuda</a></li>
    @auth
    <li class="fim"><button class="abre" type="button" aria-expanded="false">{{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</button><ul class="sub">
      <li class="titulo">{{ auth()->user()->nomeNivel() }}</li>
      @can('nivel', 3)
      <li><a href="{{ route('trabalho') }}">Área de trabalho</a></li>
      <li><a href="{{ route('ficha') }}">Nova ficha<small>Datar uma palavra</small></a></li>
      <li><a href="{{ route('obra.criar') }}">Nova obra<small>Inserir texto no corpus</small></a></li>
      <li><a href="{{ route('historico') }}">Histórico<small>Quem mudou o quê</small></a></li>
      @endcan
      <li><form method="post" action="{{ route('logout') }}">@csrf<button>Sair</button></form></li>
    </ul></li>
    @else
    <li class="fim"><a class="entrar" href="{{ route('login') }}">Entrar</a></li>
    @endauth
  </ul>
</div></nav>
<main id="conteudo">
  @yield('largo')
  <div class="caixa">
    @foreach(['ok' => '', 'erro' => 'erro'] as $k => $c) @if(session($k))<p class="aviso {{ $c }}" role="status">{{ session($k) }}</p>@endif @endforeach
    @if($errors->any())<div class="aviso erro" role="alert"><b>Confira o formulário:</b><ul style="margin:4px 0 0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @yield('content')
  </div>
</main>
<footer class="rodape"><div class="caixa">
  <div>Dicionário Etimológico da Língua Portuguesa | <a href="{{ route('inicio') }}">DELPo</a><br>Núcleo de Apoio à Pesquisa em Etimologia e História da Língua Portuguesa | <a href="{{ route('pagina') }}">NEHiLP</a><br>Universidade de São Paulo | <a href="https://www.usp.br">USP</a></div>
  <ul><li><a href="{{ route('ajuda') }}">Ajuda</a></li><li><a href="{{ route('pagina') }}">O projeto</a></li><li><a href="{{ route('glossario') }}">Glossário</a></li></ul>
</div></footer>
<script src="{{ asset('js/delpo.js') }}?v={{ @filemtime(public_path('js/delpo.js')) }}"></script>
@stack('js')
</body></html>
