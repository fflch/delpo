@extends('layouts.app') @section('titulo', 'A página expirou')
@section('content')
<div class="cartao"><h1>A página expirou</h1><p>Volte, recarregue a página e envie de novo.</p><p><a class="bt" href="{{ route('inicio') }}">Ir para o início</a></p></div>
@endsection
