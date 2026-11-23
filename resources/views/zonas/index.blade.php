@extends('layouts.app')
@section('titulo', 'Zonas de delivery')
@section('web')
<div class="barra-titulo">
    <h1>Zonas de delivery</h1>
    <a class="boton" href="{{ route('zonas.crear') }}">Nueva zona</a>
</div>
<p class="ayuda">Barrios y tarifa de la moto que ve la cajera al registrar un delivery. El cambio aplica a los pedidos nuevos.</p>

<table class="tabla">
    <thead>
        <tr><th>Barrio</th><th>Tarifa de la moto</th><th>Recargo por lluvia</th><th>Estado</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        @forelse ($zonas as $z)
            <tr>
                <td>{{ $z->nombre }}</td>
                <td>Bs {{ dinero($z->tarifa_base) }}</td>
                <td>+Bs {{ dinero($z->recargo_lluvia) }}</td>
                <td>{{ $z->activo ? 'Activa' : 'Pausada' }}</td>
                <td class="acciones">
                    <a href="{{ route('zonas.editar', $z) }}">Editar</a>
                    <a href="{{ route('zonas.confirmar-eliminar', $z) }}">Eliminar</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Todavía no hay zonas. Agregue la primera con «Nueva zona».</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
