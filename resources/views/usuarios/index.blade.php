@extends('layouts.app')
@section('titulo', 'Usuarios y roles')
@section('web')
@php
    $descripciones = [
        'Propietaria' => 'Administración del panel web, caja y arqueo',
        'Cajera'      => 'Pedidos, delivery y cobro',
        'Cocina'      => 'Cola de cocina y cambio de estado de los pedidos',
    ];
    $estadoTexto = fn ($u) => match ($u->estado) {
        'pendiente' => 'Pendiente',
        'rechazado' => 'Rechazado',
        default     => $u->activo ? 'Activo' : 'Inactivo',
    };
    $pendientes = $usuarios->where('estado', 'pendiente')->count();
@endphp
<h1>Usuarios y roles</h1>

@if ($pendientes > 0)
    <div class="aviso aviso--ok" role="status">Hay {{ $pendientes }} solicitud{{ $pendientes === 1 ? '' : 'es' }} de acceso pendiente{{ $pendientes === 1 ? '' : 's' }}: apruébela{{ $pendientes === 1 ? '' : 's' }} o recházela{{ $pendientes === 1 ? '' : 's' }} en la tabla.</div>
@endif

<table class="tabla">
    <thead>
        <tr><th>Usuario</th><th>Nombre</th><th>Roles</th><th>Estado</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        @foreach ($usuarios as $u)
            <tr>
                <td>{{ $u->usuario }}</td>
                <td>{{ $u->nombre_completo }}</td>
                <td>
                    @if ($u->estado === 'activo')
                        {{ $u->roles->sortBy('id')->pluck('nombre')->implode(', ') }}
                    @else
                        {{ $u->rolSolicitado?->nombre ?? '—' }} (solicitado)
                    @endif
                </td>
                <td>{{ $estadoTexto($u) }}</td>
                <td class="acciones">
                    @if ($u->estado !== 'activo')
                        <form method="POST" action="{{ route('usuarios.aprobar', $u) }}">@csrf<button class="boton boton--chico" type="submit">Aprobar</button></form>
                    @endif
                    @if ($u->estado === 'pendiente')
                        <form method="POST" action="{{ route('usuarios.rechazar', $u) }}">@csrf<button class="boton boton--claro boton--chico" type="submit">Rechazar</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

@foreach ($usuarios->where('estado', 'activo') as $u)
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
