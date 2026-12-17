@extends('layouts.app') @section('titulo', 'Muitas consultas seguidas')
@section('content')
<div class="cartao"><h1>Muitas consultas seguidas</h1><p>Espere um minuto e tente outra vez.</p><p><a class="bt" href="{{ route('inicio') }}">Ir para o início</a></p></div>
@endsection
