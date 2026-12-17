@if($paginator->hasPages())
<nav class="pg" aria-label="Páginas">
@if(!$paginator->onFirstPage())<a href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>@endif
@foreach($elements as $el) @if(is_string($el))<span class="info">…</span>@else @foreach($el as $p => $u) @if($p == $paginator->currentPage())<span class="atual" aria-current="page">{{ $p }}</span>@else<a href="{{ $u }}">{{ $p }}</a>@endif @endforeach @endif @endforeach
@if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Próxima</a>@endif
</nav>
@endif
