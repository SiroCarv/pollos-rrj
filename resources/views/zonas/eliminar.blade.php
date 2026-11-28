@extends('layouts.app')
@section('titulo', 'Eliminar zona de delivery')
@section('web')
@include('partials.cabecera', ['titulo' => 'Eliminar zona de delivery', 'dibujo' => 'moto'])
<a class="enlace-volver" href="{{ route('zonas.index') }}">&lsaquo; Volver a zonas de delivery</a>

<form class="tarjeta tarjeta--angosta" method="POST" action="{{ route('zonas.eliminar', $zona) }}">
    @csrf
    @method('DELETE')
    <h2>¿Eliminar la zona {{ $zona->nombre }} (Bs {{ dinero($zona->tarifa_base) }})?</h2>
    <p>La zona dejará de aparecer al registrar pedidos nuevos.</p>
    <p>Los pedidos anteriores conservan su tarifa y su historial.</p>
    <p class="ayuda">Si solo quieres pausarla, desmarca «Zona activa» al editar.</p>
    <div class="botones">
        <a class="boton boton--claro" href="{{ route('zonas.index') }}">Cancelar</a>
        <button class="boton boton--peligro" type="submit">Sí, eliminar</button>
    </div>
</form>
@endsection
