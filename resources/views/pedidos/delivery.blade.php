@extends('layouts.app')
@section('titulo', 'Barrio y lluvia')
@section('paso', '4 de 4')
@section('atras', route('pedidos.canal'))
@section('contenido')
<form method="POST" action="{{ route('pedidos.delivery') }}">
    @csrf
    <h2 class="subtitulo">Barrio de entrega</h2>
    <select class="campo" name="zona_id" id="zona" aria-label="Barrio de entrega">
        <option value="">Seleccione un barrio</option>
        @foreach ($zonas as $z)
            <option value="{{ $z->id }}" data-tarifa="{{ dinero($z->tarifa_base) }}" data-recargo="{{ dinero($z->recargo_lluvia) }}" data-nombre="{{ $z->nombre }}"
                {{ (string) old('zona_id', $datos['zona_id'] ?? '') === (string) $z->id ? 'selected' : '' }}>{{ $z->nombre }} · Bs {{ dinero($z->tarifa_base) }}</option>
        @endforeach
    </select>
    <p class="ayuda">Tarifas: Villa Sol 1 y 2 Bs 6 · Villa Arturo y Tundi Bs 7 · Viana Bs 8 · Jorori Bs 10</p>

    <label class="tarjeta fila fila--campo">
        <span>Lluvia (recargo <span id="recargo-texto">+Bs 1</span>)</span>
        <input type="checkbox" name="lluvia" value="1" id="lluvia" {{ old('lluvia', $datos['lluvia'] ?? false) ? 'checked' : '' }}>
    </label>

    <div class="tarjeta">
        <div class="fila"><span>Subtotal</span><span>Bs {{ dinero($calculo['subtotal']) }}</span></div>
        <div class="fila"><span id="t-moto">Tarifa de moto</span><span id="v-moto">Bs 0</span></div>
        <div class="fila"><span>Recargo de lluvia</span><span id="v-lluvia">Bs 0</span></div>
        <div class="fila fila--total"><span>Total</span><strong id="v-total">Bs {{ dinero($calculo['subtotal']) }}</strong></div>
    </div>

    <div class="acciones acciones--dos">
        <a class="boton boton--claro" href="{{ route('pedidos.canal') }}">Atrás</a>
        <button class="boton" type="submit">Ver resumen</button>
    </div>
</form>

@if ($errors->has('zona_id'))
    <div class="modal" id="modal-barrio" role="alertdialog" aria-labelledby="modal-titulo">
        <div class="modal__caja">
            <h2 id="modal-titulo">Falta el barrio</h2>
            <p>El pedido es delivery. Elija el barrio para calcular la tarifa de la moto antes de continuar.</p>
            <button type="button" class="boton boton--bloque" onclick="document.getElementById('modal-barrio').remove()">Entendido</button>
        </div>
    </div>
@endif
@endsection
@push('scripts')
<script>
(function () {
    var sub = {{ $calculo['subtotal'] }};
    var zona = document.getElementById('zona'), lluvia = document.getElementById('lluvia');
    function pintar() {
        var o = zona.options[zona.selectedIndex], tarifa = 0, rec = 0;
        if (o && o.value) { tarifa = parseFloat(o.dataset.tarifa); rec = lluvia.checked ? parseFloat(o.dataset.recargo) : 0;
            document.getElementById('recargo-texto').textContent = '+Bs ' + o.dataset.recargo;
            document.getElementById('t-moto').textContent = 'Tarifa de moto (' + o.dataset.nombre + ')'; }
        document.getElementById('v-moto').textContent = 'Bs ' + tarifa;
        document.getElementById('v-lluvia').textContent = 'Bs ' + rec;
        document.getElementById('v-total').textContent = 'Bs ' + (sub + tarifa + rec);
    }
    zona.addEventListener('change', pintar); lluvia.addEventListener('change', pintar); pintar();
})();
</script>
@endpush
