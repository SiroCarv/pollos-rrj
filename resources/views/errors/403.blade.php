@extends('layouts.app')
@section('titulo', 'Acceso restringido')
@section('web')
    @php
        $rolPropio = auth()->user()->roles()->orderBy('rol.id')->pluck('nombre')->implode(', ');
    @endphp
    <h1>Acceso restringido</h1>
    <div class="tarjeta">
        <h2>No tiene permiso para esta sección</h2>
        <p>Su rol ({{ $rolPropio }}) no incluye los reportes, el menú, las compras ni la gestión de usuarios del panel web.</p>
        <p>Use la aplicación móvil para pedidos, delivery y cobro.</p>
    </div>
@endsection
