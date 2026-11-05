@extends('layouts.app')
@section('titulo', 'Usuarios y roles')
@section('web')
<h1>Usuarios y roles</h1>
<p class="ayuda">Cada usuario puede tener uno o varios roles. En esta etapa la propietaria tiene los tres.</p>
@foreach ($usuarios as $u)
    <form class="tarjeta" method="POST" action="{{ route('usuarios.roles', $u) }}">
        @csrf
        <div class="fila"><strong>{{ $u->usuario }}</strong><span>{{ $u->nombre_completo }} · {{ $u->activo ? 'Activo' : 'Inactivo' }}</span></div>
        <div class="roles-lista">
            @foreach ($roles as $r)
                <label class="rol-check"><input type="checkbox" name="roles[]" value="{{ $r->id }}" {{ $u->roles->contains('id', $r->id) ? 'checked' : '' }}> {{ $r->nombre }}
                    <small>{{ ['Propietaria' => 'Administración, reportes, caja y compras', 'Cajera' => 'Pedidos, delivery y cobro', 'Cocina' => 'Cola de cocina y estados'][$r->nombre] ?? '' }}</small></label>
            @endforeach
        </div>
        <button class="boton" type="submit">Guardar roles</button>
    </form>
@endforeach
@endsection
