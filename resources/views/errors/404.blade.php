@extends('layouts.app') @section('titulo', 'Página não encontrada')
@section('content')
<div class="cartao"><h1>Página não encontrada</h1><p>O endereço não existe ou o registro foi removido.</p><p><a class="bt" href="{{ route('inicio') }}">Ir para o início</a></p></div>
@endsection
