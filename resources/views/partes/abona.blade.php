@php use App\Support\{Corpus, Texto}; @endphp
<blockquote class="abona"><p>{!! Corpus::exibir($at->contexto->conteudo, $at->forma) !!}</p>
<cite>{{ $at->obra->autoria() }}. <a href="{{ route('obra', $at->obra) }}">{{ $at->obra->titulo }}</a>, {{ $at->obra->dataExibida() }}.
@if($at->colaborador)<span class="fraco">Datado por {{ $at->colaborador }}.</span>@endif</cite>
@can('nivel', 4)<form method="post" action="{{ route('atestacao.excluir', $at) }}" data-confirma="Excluir esta atestação? As datas do lema serão recalculadas." class="naoimp" style="display:inline">@csrf @method('delete')<button class="bt mini perigo">Excluir atestação</button></form>@endcan
</blockquote>
