@extends('layouts.app')
@section('titulo', 'Acceso restringido')
@section('web')
    @php
        $rolPropio = auth()->user()->roles()->orderBy('rol.id')->pluck('nombre')->implode(', ');
        $puedeCaja = auth()->user()->puede('caja');
        $usaApp = auth()->user()->puede('pedidos', 'cocina');
    @endphp
    @include('partials.cabecera', ['titulo' => 'Acceso restringido', 'dibujo' => 'candado'])
    <div class="tarjeta">
        <h2>No tiene permiso para esta sección</h2>
        <p>Su rol ({{ $rolPropio }}) no incluye esta sección. Si la necesita, pídasela a la propietaria.</p>
        @if ($puedeCaja)
            <p>Sí puede abrir la caja{{ $usaApp ? '; para pedidos, delivery y cobro use la aplicación móvil' : '' }}.</p>
        @elseif ($usaApp)
            <p>Su trabajo está en la aplicación móvil.</p>
        @endif
    </div>
@endsection
