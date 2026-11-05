@extends('layouts.app')
@section('titulo', 'Cobrar pedido')
@section('atras', route('pedidos.resumen'))
@section('contenido')
@php $total = $calculo['total']; $metodo = old('metodo_pago', 'efectivo'); @endphp
<form method="POST" action="{{ route('pedidos.cobro') }}" id="form-cobro">
    @csrf
    <p class="ayuda">Total a cobrar</p>
    <p class="gran-total">Bs {{ dinero($total) }}</p>

    <h2 class="subtitulo">Método de pago</h2>
    <div class="segmentos">
        <label class="segmento"><input type="radio" name="metodo_pago" value="efectivo" {{ $metodo === 'efectivo' ? 'checked' : '' }}><span>Efectivo</span></label>
        <label class="segmento"><input type="radio" name="metodo_pago" value="qr" {{ $metodo === 'qr' ? 'checked' : '' }}><span>QR</span></label>
    </div>

    <section id="bloque-efectivo">
        <h2 class="subtitulo">Billete recibido (Bs)</h2>
        <div class="segmentos">
            @foreach ($billetes as $b)
                <label class="segmento"><input type="radio" name="billete" value="{{ $b }}"><span>{{ $b }}</span></label>
            @endforeach
        </div>
        <label class="campo-etq">Otro monto (opcional)
            <input class="campo" type="number" step="0.5" min="0" name="monto_recibido" id="monto" value="{{ old('monto_recibido') }}" inputmode="decimal">
        </label>
        <div class="tarjeta">
            <small>Cambio a devolver</small>
            <p class="gran-total" id="cambio">—</p>
            <p class="ayuda" id="cambio-detalle"></p>
        </div>
    </section>

    <section id="bloque-qr" hidden>
        <div class="tarjeta">
            <strong>Pago por QR</strong>
            <p>El cliente paga por QR (fuera de la app). La app solo registra que se pagó por QR.</p>
            <p class="ayuda">Confirme cuando el cliente haya pagado.</p>
        </div>
    </section>

    <div class="acciones">
        <button class="boton boton--bloque" type="submit" id="confirmar">Confirmar cobro y enviar a cocina</button>
    </div>
</form>
@endsection
@push('scripts')
<script>
(function () {
    var total = {{ $total }};
    var monto = document.getElementById('monto');
    var ef = document.getElementById('bloque-efectivo'), qr = document.getElementById('bloque-qr');
    function metodo() { return document.querySelector('input[name="metodo_pago"]:checked').value; }
    function pintar() {
        var m = metodo();
        ef.hidden = m !== 'efectivo'; qr.hidden = m !== 'qr';
        document.getElementById('confirmar').textContent = m === 'qr' ? 'Confirmar pago por QR y enviar a cocina' : 'Confirmar cobro y enviar a cocina';
        document.querySelectorAll('.segmento').forEach(function (s) { s.classList.toggle('segmento--activo', s.querySelector('input').checked); });
        var v = parseFloat(monto.value), c = document.getElementById('cambio'), d = document.getElementById('cambio-detalle');
        if (isNaN(v)) { c.textContent = '—'; d.textContent = ''; }
        else if (v < total) { c.textContent = 'Falta Bs ' + (total - v); d.textContent = 'El billete no alcanza para el total.'; }
        else { c.textContent = 'Bs ' + (v - total); d.textContent = 'Billete ' + v + ' − total ' + total + ' = cambio ' + (v - total); }
    }
    document.querySelectorAll('input[name="billete"]').forEach(function (r) {
        r.addEventListener('change', function () { monto.value = r.value; pintar(); });
    });
    monto.addEventListener('input', function () { document.querySelectorAll('input[name="billete"]').forEach(function (r) { r.checked = r.value === monto.value; }); pintar(); });
    document.addEventListener('change', pintar);
    pintar();
})();
</script>
@endpush
