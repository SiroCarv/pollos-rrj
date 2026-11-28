@extends('layouts.app')
@section('titulo', 'Acceso restringido')
@section('web')
    @php
        $rolPropio = auth()->user()->roles()->orderBy('rol.id')->pluck('nombre')->implode(', ');
        $puedeCaja = auth()->user()->tieneRol('Cajera', 'Propietaria');
    @endphp
    @include('partials.cabecera', ['titulo' => 'Acceso restringido', 'dibujo' => 'candado'])
    <div class="tarjeta">
        <h2>No tiene permiso para esta sección</h2>
        <p>Su rol ({{ $rolPropio }}) no incluye los reportes, las zonas de delivery, las compras ni la gestión de usuarios.</p>
        <p>{{ $puedeCaja ? 'Sí puede abrir la caja; para pedidos, delivery y cobro use la aplicación móvil.' : 'Su trabajo está en la aplicación móvil.' }}</p>
    </div>
@endsection
