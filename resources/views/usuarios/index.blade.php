@extends('layouts.app')
@section('titulo', 'Usuarios y roles')
@section('web')
@php
    $descripciones = [
        'Propietaria' => 'Administración, reportes, menú, compras e historial de cajas',
        'Cajera'      => 'Pedidos, delivery, cobro y apertura y cierre de caja',
        'Cocina'      => 'Cola de cocina, estados y arroz agotado',
    ];
    $estadoTexto = fn ($u) => match ($u->estado) {
        'pendiente' => 'Pendiente',
        'rechazado' => 'Rechazado',
        default     => $u->activo ? 'Activo' : 'Inactivo',
    };
    $pendientes = $usuarios->where('estado', 'pendiente')->count();
@endphp
<div class="barra-titulo">
    @include('partials.cabecera', ['titulo' => 'Usuarios y roles', 'dibujo' => 'llave'])
    <span class="botones">
        <a class="boton boton--claro" href="{{ route('roles.index') }}">Gestionar roles</a>
        <a class="boton" href="{{ route('usuarios.crear') }}">Nuevo usuario</a>
    </span>
</div>

@if (session('clave_temporal'))
    <div class="tarjeta clave-temporal" role="status">
        <h2>Contraseña temporal de {{ session('clave_temporal')['usuario'] }}</h2>
        <p class="clave-temporal__valor">{{ session('clave_temporal')['clave'] }}</p>
        <p class="ayuda">Entrégasela ahora: no se vuelve a mostrar. Al ingresar con ella tendrá que elegir una nueva.</p>
    </div>
@endif

@if ($pendientes > 0)
    <div class="aviso aviso--ok" role="status">Hay {{ $pendientes }} solicitud{{ $pendientes === 1 ? '' : 'es' }} de acceso pendiente{{ $pendientes === 1 ? '' : 's' }}: apruébela{{ $pendientes === 1 ? '' : 's' }} o recházela{{ $pendientes === 1 ? '' : 's' }} en la tabla.</div>
@endif

<div class="tabla-ancha">
    <table class="tabla">
        <thead>
            <tr><th>Usuario</th><th>Nombre</th><th>Correo</th><th>Roles</th><th>Estado</th><th>Acciones</th></tr>
        </thead>
        <tbody>
            @foreach ($usuarios as $u)
                <tr>
                    <td>{{ $u->usuario }}</td>
                    <td>{{ $u->nombre_completo }}</td>
                    <td>
                        @if ($u->tieneRol('Propietaria'))
                            {{ $u->email ?? '—' }}
                        @else
                            <form class="correo-fila" method="POST" action="{{ route('usuarios.corregir-correo', $u) }}">
                                @csrf
                                <input class="campo" type="email" name="correo" maxlength="100" required value="{{ $u->email }}" placeholder="Sin correo" aria-label="Correo de {{ $u->usuario }}">
                                <button class="boton boton--claro boton--chico" type="submit">Guardar</button>
                            </form>
                        @endif
                    </td>
                    <td>
                        @if ($u->estado === 'activo')
                            {{ $u->roles->sortBy('id')->pluck('nombre')->implode(', ') }}
                        @else
                            {{ $u->rolSolicitado?->nombre ?? '—' }} (solicitado)
                        @endif
                    </td>
                    <td>{{ $estadoTexto($u) }}@if ($u->solicitudesPendientes->isNotEmpty()) <span class="etiqueta etiqueta--aviso">pidió recuperar clave</span>@endif</td>
                    <td class="acciones">
                        @if ($u->solicitudesPendientes->isNotEmpty())
                            <form method="POST" action="{{ route('usuarios.restablecer', $u) }}">@csrf<button class="boton boton--chico" type="submit">Restablecer contraseña</button></form>
                        @endif
                        @if ($u->estado !== 'activo')
                            <form method="POST" action="{{ route('usuarios.aprobar', $u) }}">@csrf<button class="boton boton--chico" type="submit">Aprobar</button></form>
                        @endif
                        @if ($u->estado === 'pendiente')
                            <form method="POST" action="{{ route('usuarios.rechazar', $u) }}">@csrf<button class="boton boton--claro boton--chico" type="submit">Rechazar</button></form>
                        @endif
                        @unless ($u->is(auth()->user()))
                            <form method="POST" action="{{ route('usuarios.eliminar', $u) }}" onsubmit="return confirm(@js('¿Eliminar la cuenta de ' . $u->usuario . '? Ya no podrá ingresar.'))">
                                @csrf
                                @method('DELETE')
                                <button class="boton boton--claro boton--chico" type="submit">Eliminar</button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@foreach ($usuarios->where('estado', 'activo') as $u)
    <form class="tarjeta" method="POST" action="{{ route('usuarios.roles', $u) }}">
        @csrf
        <h2>Asignar roles al usuario: {{ $u->usuario }}</h2>
        <div class="roles-lista">
            @foreach ($roles as $r)
                <label class="rol-fila">
                    <span class="rol-check"><input type="checkbox" name="roles[]" value="{{ $r->id }}" {{ $u->roles->contains('id', $r->id) ? 'checked' : '' }}> {{ $r->nombre }}</span>
                    <span class="rol-desc">{{ $descripciones[$r->nombre] ?? 'Rol creado: ' . mb_strtolower($r->modulos_texto) }}</span>
                </label>
            @endforeach
        </div>
        <button class="boton" type="submit">Guardar roles</button>
    </form>
@endforeach

{{-- Solo mientras la cuenta no tiene correo: sin él no hay cómo recuperar la contraseña. --}}
@unless (auth()->user()->email)
<form class="tarjeta tarjeta--angosta" method="POST" action="{{ route('usuarios.correo') }}">
    @csrf
    <h2>Mi correo para recuperar la contraseña</h2>
    <p class="aviso aviso--info">Todavía no registraste un correo: sin él no podrás recuperar tu contraseña si la olvidas.</p>
    <label class="campo-etq">Correo
        <input class="campo" type="email" name="email" maxlength="100" required value="{{ old('email') }}">
    </label>
    <label class="campo-etq">Tu contraseña actual
        <input class="campo" type="password" name="password_actual" required autocomplete="current-password">
    </label>
    <button class="boton" type="submit">Guardar correo</button>
</form>
@endunless
@endsection
