{{-- Selector de rango de los reportes (W05 y W06). --}}
<form method="GET" action="{{ route($ruta) }}" class="rango">
    <label class="campo-etq">Desde
        <input class="campo" type="date" name="desde" value="{{ $desde->toDateString() }}" required>
    </label>
    <label class="campo-etq">Hasta
        <input class="campo" type="date" name="hasta" value="{{ $hasta->toDateString() }}" required>
    </label>
    <button class="boton" type="submit">Consultar</button>
</form>
