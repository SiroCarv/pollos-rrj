@extends('layouts.app')
@section('titulo', 'Menú y tarifas')
@section('web')
@include('partials.cabecera', ['titulo' => 'Menú y tarifas', 'dibujo' => 'pollo'])
<p class="ayuda">Los cambios de precios y tarifas se aplican a los pedidos nuevos; los anteriores conservan lo que se cobró.</p>

<div class="menu-tarifas">
    <section>
        <div class="barra-titulo">
            <h2 class="subtitulo">Menú</h2>
            <a class="boton" href="{{ route('menu.crear') }}">Nuevo ítem</a>
        </div>
        <div class="tabla-ancha">
            <table class="tabla">
                <thead>
                    <tr><th>Ítem</th><th>Categoría</th><th>Precio</th><th>Estado</th><th><span class="solo-lector">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($productos as $p)
                        <tr>
                            <td>{{ $p->nombre }}</td>
                            <td>{{ $p->categoria->nombre }}</td>
                            <td>Bs {{ dinero($p->precio) }}</td>
                            <td>{{ $p->disponible ? 'Activo' : 'Inactivo' }}</td>
                            <td class="acciones">
                                <a href="{{ route('menu.editar', $p) }}">Editar</a>
                                @php($aviso = in_array($p->nombre, \App\Services\CalculadoraPedido::RECARGOS, true) ? ' La cajera ya no podrá elegir esa opción.' : '')
                                <form method="POST" action="{{ route('menu.eliminar', $p) }}" onsubmit="return confirm(@js('¿Eliminar ' . $p->nombre . ' del menú?' . $aviso))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="pildora" type="submit">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <div class="barra-titulo">
            <h2 class="subtitulo">Zonas de delivery y tarifas</h2>
            <a class="boton" href="{{ route('zonas.crear') }}">Nueva zona</a>
        </div>

        {{-- SCRUM-50: búsqueda y botón de orden A–Z / Z–A. Con JavaScript no recarga la página; sin él, envía el formulario. --}}
        <form class="buscador" method="GET" action="{{ route('menu.index') }}" role="search">
            <input type="hidden" name="orden" id="orden-zona" value="{{ $orden }}">
            <input class="campo" type="search" name="buscar" id="buscar-zona" value="{{ $buscar }}" placeholder="Buscar barrio" aria-label="Buscar barrio" autocomplete="off" maxlength="50">
            <button class="boton boton--claro" type="submit">Buscar</button>
            <button class="boton boton--claro" type="submit" name="orden" id="ordenar-zonas" value="{{ $orden === 'az' ? 'za' : 'az' }}">{{ $orden === 'az' ? 'Ordenar Z–A' : 'Ordenar A–Z' }}</button>
        </form>

        <div class="tabla-ancha">
            <table class="tabla" id="tabla-zonas">
                <thead>
                    <tr><th>Barrio</th><th>Tarifa</th><th>Lluvia</th><th><span class="solo-lector">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($zonas as $z)
                        <tr data-barrio="{{ $z->nombre }}" @if (! in_array($z->id, $coinciden)) hidden @endif>
                            <td>{{ $z->nombre }}@unless ($z->activo) <span class="etiqueta etiqueta--aviso">Pausada</span>@endunless</td>
                            <td>Bs {{ dinero($z->tarifa_base) }}</td>
                            <td>+Bs {{ dinero($z->recargo_lluvia) }}</td>
                            <td class="acciones">
                                <a href="{{ route('zonas.editar', $z) }}">Editar</a>
                                <a href="{{ route('zonas.confirmar-eliminar', $z) }}">Eliminar</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="vacio"><img src="{{ dibujo('moto') }}" alt="">Todavía no hay zonas. Agregue la primera con «Nueva zona».</td></tr>
                    @endforelse
                    <tr id="sin-resultados" @if (! ($zonas->isNotEmpty() && ! $coinciden)) hidden @endif>
                        <td colspan="4" class="vacio">Ningún barrio coincide con la búsqueda.</td>
                    </tr>
                </tbody>
                @if ($recargos->isNotEmpty())
                    <tfoot>
                        <tr>
                            <th>Recargo por lluvia</th>
                            <th colspan="2">{{ $recargos->map(fn ($r) => 'Bs ' . dinero($r))->implode(' o ') }}</th>
                            <th><a href="{{ route('zonas.lluvia') }}">Editar</a></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/zonas.js') }}"></script>
@endpush
