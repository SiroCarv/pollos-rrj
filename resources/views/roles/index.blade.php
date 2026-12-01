@extends('layouts.app')
@section('titulo', 'Roles y módulos')
@section('web')
@include('partials.cabecera', ['titulo' => 'Roles y módulos', 'dibujo' => 'llave'])
<a class="enlace-volver" href="{{ route('usuarios.index') }}">&lsaquo; Volver a usuarios y roles</a>

<div class="tabla-ancha">
    <table class="tabla">
        <thead>
            <tr><th>Rol</th><th>Módulos</th><th>Tipo</th><th>Usuarios</th><th>Acciones</th></tr>
        </thead>
        <tbody>
            @foreach ($roles as $r)
                <tr>
                    <td>{{ $r->nombre }}</td>
                    <td>{{ $r->nombre === 'Propietaria' ? 'Todos, con usuarios, roles y los historiales de pedidos y de cajas' : $r->modulos_texto }}</td>
                    <td>{{ $r->es_base ? 'Base' : 'Creado' }}</td>
                    <td>{{ $r->usuarios_count }}</td>
                    <td class="acciones">
                        @unless ($r->es_base)
                            <a href="{{ route('roles.editar', $r) }}">Editar</a>
                            <form method="POST" action="{{ route('roles.eliminar', $r) }}" onsubmit="return confirm('¿Eliminar este rol?')">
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

<form class="tarjeta tarjeta--angosta" method="POST" action="{{ $editado ? route('roles.actualizar', $editado) : route('roles.guardar') }}" novalidate>
    @csrf
    @if ($editado)
        @method('PUT')
        <h2>Editar rol: {{ $editado->nombre }}</h2>
        <p class="ayuda">El cambio se aplica a todos los usuarios que tienen este rol.</p>
    @else
        <h2>Nuevo rol</h2>
        <label class="campo-etq">Nombre del rol
            <input class="campo" type="text" name="nombre" maxlength="30" value="{{ old('nombre') }}" required>
        </label>
    @endif

    @php($marcados = (array) old('modulos', $editado?->clavesModulos() ?? []))
    <fieldset class="opciones opciones--dos">
        <legend>Módulos a los que accede</legend>
        @foreach (\App\Models\Rol::MODULOS as $clave => $nombre)
            <label class="campo-check">
                <input type="checkbox" name="modulos[]" value="{{ $clave }}" @checked(in_array($clave, $marcados, true))>
                {{ $nombre }}
            </label>
        @endforeach
    </fieldset>

    <div class="botones">
        @if ($editado)
            <a class="boton boton--claro" href="{{ route('roles.index') }}">Cancelar</a>
        @endif
        <button class="boton" type="submit">{{ $editado ? 'Guardar módulos' : 'Crear rol' }}</button>
    </div>
</form>
<p class="ayuda">El nombre no puede repetirse. Los roles base y los que tienen usuarios no se eliminan.</p>
@endsection
