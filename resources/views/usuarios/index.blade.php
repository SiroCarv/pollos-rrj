@extends('layouts.app')
@section('titulo', 'Usuarios y roles')
@section('web')
@php
    $descripciones = [
        'Propietaria' => 'Administración, reportes, menú y compras',
        'Cajera'      => 'Pedidos, delivery y cobro',
        'Cocina'      => 'Cola de cocina, estados y arroz agotado',
    ];
@endphp
<h1>Usuarios y roles</h1>

<table class="tabla">
    <thead>
        <tr><th>Usuario</th><th>Nombre</th><th>Roles</th><th>Estado</th></tr>
    </thead>
    <tbody>
        @foreach ($usuarios as $u)
            <tr>
                <td>{{ $u->usuario }}</td>
                <td>{{ $u->nombre_completo }}</td>
                <td>{{ $u->roles->sortBy('id')->pluck('nombre')->implode(', ') }}</td>
                <td>{{ $u->activo ? 'Activo' : 'Inactivo' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<p class="ayuda">En esta etapa la propietaria es la única usuaria</p>

@foreach ($usuarios as $u)
    <form class="tarjeta" method="POST" action="{{ route('usuarios.roles', $u) }}">
        @csrf
        <h2>Asignar roles al usuario: {{ $u->usuario }}</h2>
        <div class="roles-lista">
            @foreach ($roles as $r)
                <label class="rol-fila">
                    <span class="rol-check"><input type="checkbox" name="roles[]" value="{{ $r->id }}" {{ $u->roles->contains('id', $r->id) ? 'checked' : '' }}> {{ $r->nombre }}</span>
                    <span class="rol-desc">{{ $descripciones[$r->nombre] ?? '' }}</span>
                </label>
            @endforeach
        </div>
        <button class="boton" type="submit">Guardar roles</button>
    </form>
@endforeach
@endsection
