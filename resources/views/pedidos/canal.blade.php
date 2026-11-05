@extends('layouts.app')
@section('titulo', 'Canal y tipo de entrega')
@section('paso', '3 de 4')
@section('atras', route('pedidos.extras'))
@section('contenido')
<form method="POST" action="{{ route('pedidos.canal') }}">
    @csrf
    <h2 class="subtitulo">¿Por qué canal llegó el pedido?</h2>
    <div class="segmentos" role="radiogroup">
        @foreach (\App\Models\Pedido::CANALES as $valor => $texto)
            <label class="segmento">
                <input type="radio" name="tipo_pedido" value="{{ $valor }}" {{ old('tipo_pedido', $datos['tipo_pedido'] ?? null) === $valor ? 'checked' : '' }}>
                <span>{{ $texto }}</span>
            </label>
        @endforeach
    </div>

    <h2 class="subtitulo">Tipo de entrega</h2>
    <div class="segmentos" role="radiogroup">
        @foreach (\App\Models\Pedido::ENTREGAS as $valor => $texto)
            <label class="segmento">
                <input type="radio" name="tipo_entrega" value="{{ $valor }}" {{ old('tipo_entrega', $datos['tipo_entrega'] ?? null) === $valor ? 'checked' : '' }}>
                <span>{{ $texto }}</span>
            </label>
        @endforeach
    </div>

    <div class="tarjeta" id="comanda">
        <strong>Comanda:</strong> <span id="comanda-texto">Elija canal y tipo de entrega</span>
    </div>
    <p class="ayuda" id="aviso-delivery" hidden>Delivery pide el barrio en el siguiente paso.</p>

    <div class="acciones acciones--dos">
        <a class="boton boton--claro" href="{{ route('pedidos.extras') }}">Atrás</a>
        <button class="boton" type="submit">Siguiente</button>
    </div>
</form>
@endsection
@push('scripts')
<script>
(function () {
    var texto = document.getElementById('comanda-texto'), aviso = document.getElementById('aviso-delivery');
    function val(n) { var r = document.querySelector('input[name="' + n + '"]:checked'); return r ? r.nextElementSibling.textContent : null; }
    function pintar() {
        var c = val('tipo_pedido'), e = val('tipo_entrega');
        texto.textContent = (c && e) ? c + ' · ' + e : 'Elija canal y tipo de entrega';
        aviso.hidden = e !== 'Delivery';
        document.querySelectorAll('.segmento').forEach(function (s) { s.classList.toggle('segmento--activo', s.querySelector('input').checked); });
    }
    document.addEventListener('change', pintar); pintar();
})();
</script>
@endpush
