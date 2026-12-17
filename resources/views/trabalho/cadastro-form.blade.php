@extends('layouts.app') @section('titulo', $t['titulo'])
@section('content')
<p><a href="{{ route('cadastro', $tipo) }}">{{ $t['titulo'] }}</a></p><h1>{{ $o->exists ? 'Editar' : 'Novo registro' }}</h1><p class="intro">{{ $t['ajuda'] }}</p>
<form class="cartao" method="post" action="{{ $o->exists ? route('cadastro.atualizar', [$tipo, $o->id]) : route('cadastro.gravar', $tipo) }}">@csrf @if($o->exists) @method('put') @endif
<div class="campos">@foreach($t['campos'] as $k => [$rot, $ct, $regra, $aj])<div class="campo {{ $ct === 'area' ? 'todo' : '' }}">
@if($ct === 'sim')<label class="marc"><input type="checkbox" name="{{ $k }}" value="1" @checked(old($k, $o->$k))> {{ $rot }}</label>
@else<label for="f-{{ $k }}">{{ $rot }}{{ str_starts_with($regra, 'required') ? ' *' : '' }}</label>
@if($ct === 'area')<textarea id="f-{{ $k }}" name="{{ $k }}" rows="5">{{ old($k, $o->$k) }}</textarea>
@elseif($ct === 'ultralema')<select id="f-{{ $k }}" name="{{ $k }}"><option value="">—</option>@foreach($ultralemas as $u)@if($u->id !== $o->id)<option value="{{ $u->id }}" @selected((int) old($k, $o->$k) === $u->id)>{{ strip_tags($u->ultralema) }} ({{ $u->lingua }})</option>@endif @endforeach</select>
@else<input id="f-{{ $k }}" name="{{ $k }}" value="{{ old($k, $o->$k ?? ($k === 'colaborador' && !$o->exists ? auth()->user()->name : '')) }}" @required(str_starts_with($regra, 'required'))>@endif @endif
@if($aj)<small>{{ $aj }}</small>@endif</div>@endforeach</div><button class="bt">Gravar</button></form>
@can('nivel', 4)@if($o->exists)<form method="post" action="{{ route('cadastro.excluir', [$tipo, $o->id]) }}" data-confirma="Excluir este registro?">@csrf @method('delete')<button class="bt mini perigo">Excluir</button></form>@endif @endcan
@endsection
