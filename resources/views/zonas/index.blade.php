@extends('layouts.app')
@section('titulo', 'Zonas de delivery')
@section('web')
<div class="barra-titulo">
    @include('partials.cabecera', ['titulo' => 'Zonas de delivery', 'dibujo' => 'moto'])
    <a class="boton" href="{{ route('zonas.crear') }}">Nueva zona</a>
</div>
<p class="ayuda">Barrios y tarifa de la moto que ve la cajera al registrar un delivery. El cambio aplica a los pedidos nuevos.</p>

{{-- SCRUM-50: búsqueda y botón de orden A–Z / Z–A. Con JavaScript no recarga la página; sin él, envía el formulario. --}}
<form class="buscador" method="GET" action="{{ route('zonas.index') }}" role="search">
    <input type="hidden" name="orden" id="orden-zona" value="{{ $orden }}">
    <input class="campo" type="search" name="buscar" id="buscar-zona" value="{{ $buscar }}" placeholder="Buscar barrio" aria-label="Buscar barrio" autocomplete="off" maxlength="50">
    <button class="boton boton--claro" type="submit">Buscar</button>
    <button class="boton boton--claro" type="submit" name="orden" id="ordenar-zonas" value="{{ $orden === 'az' ? 'za' : 'az' }}">{{ $orden === 'az' ? 'Ordenar Z–A' : 'Ordenar A–Z' }}</button>
</form>

<div class="tabla-ancha">
    <table class="tabla" id="tabla-zonas">
        <thead>
            <tr><th>Barrio</th><th>Tarifa de la moto</th><th>Recargo por lluvia</th><th>Estado</th><th>Acciones</th></tr>
        </thead>
        <tbody>
            @forelse ($zonas as $z)
                <tr data-barrio="{{ $z->nombre }}" @if (! in_array($z->id, $coinciden)) hidden @endif>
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
                <tr><td colspan="5" class="vacio"><img src="{{ dibujo('moto') }}" alt="">Todavía no hay zonas. Agregue la primera con «Nueva zona».</td></tr>
            @endforelse
            <tr id="sin-resultados" @if (! ($zonas->isNotEmpty() && ! $coinciden)) hidden @endif>
                <td colspan="5" class="vacio">Ningún barrio coincide con la búsqueda.</td>
            </tr>
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/zonas.js') }}"></script>
@endpush
