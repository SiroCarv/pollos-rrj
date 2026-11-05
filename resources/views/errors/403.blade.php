@extends('layouts.app')
@section('titulo', 'Acceso restringido')
@section('atras', route('panel'))
@section('contenido')
    <div class="tarjeta">
        <h2>No tiene permiso para esta sección</h2>
        <p>Su rol no incluye esta opción. Use el panel principal para ver las opciones que le corresponden.</p>
        <a class="boton" href="{{ route('panel') }}">Volver al panel</a>
    </div>
@endsection
