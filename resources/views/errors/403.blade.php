@extends('layouts.app') @section('titulo', 'Acesso restrito')
@section('content')
<div class="cartao"><h1>Acesso restrito</h1><p>{{ $exception->getMessage() ?: 'Você não tem permissão para abrir esta página.' }}</p><p><a class="bt" href="{{ route('inicio') }}">Ir para o início</a></p></div>
@endsection
