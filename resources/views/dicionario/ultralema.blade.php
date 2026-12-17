@extends('layouts.app') @section('titulo', strip_tags($u->ultralema)) @php use App\Support\Texto; @endphp
@section('content')
<p><a href="{{ route('origens') }}">Origens</a></p>
<div class="cartao"><h1>{!! Texto::html($u->ultralema) !!}</h1><p><span class="etq">{{ $u->lingua }}</span> {{ $u->remota ? 'Origem remota, reconstruída.' : 'Origem comum, documentada.' }}</p>
@if($u->origemRemota)<p>Vem de <a href="{{ route('ultralema', $u->origemRemota) }}">{!! Texto::html($u->origemRemota->ultralema) !!}</a> ({{ $u->origemRemota->lingua }}).</p>@endif
@if($u->comentario)<p>{!! nl2br(Texto::html($u->comentario), false) !!}</p>@endif
@if($u->assinatura)<p class="peq fraco">{{ $u->colaborador ?: $u->assinatura }}</p>@endif
@if($u->descendentes->isNotEmpty())<h2>Raízes que vêm dela</h2><ul>@foreach($u->descendentes as $d)<li><a href="{{ route('ultralema', $d) }}">{{ $d->ultralema }}</a> ({{ $d->lingua }})</li>@endforeach</ul>@endif
<h2>Palavras do português</h2>@if($u->acepcoes->isEmpty())<p>Nenhuma ligada ainda.</p>@else<ul>@foreach($u->acepcoes as $a)@if($a->lema)<li><a href="{{ route('verbete', $a->lema) }}">{{ $a->lema->lema }}</a></li>@endif @endforeach</ul>@endif
@can('nivel', 3)<p><a class="bt mini" href="{{ route('cadastro.editar', ['origens', $u->id]) }}">Editar</a></p>@endcan</div>
@endsection
