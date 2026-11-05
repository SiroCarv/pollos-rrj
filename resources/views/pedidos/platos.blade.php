@extends('layouts.app')
@section('titulo', 'Nuevo pedido')
@section('paso', '1 de 4')
@section('atras', route('panel'))
@section('contenido')
<form method="POST" action="{{ route('pedidos.platos') }}" id="form-platos">
    @csrf
    <h2 class="subtitulo">Pollo económico</h2>
    <div class="botones-grid">
        @foreach ($pollo as $p)
            <button type="button" class="plato" data-id="{{ $p->id }}" data-precio="{{ dinero($p->precio) }}" data-nombre="{{ $p->nombre_corto }}">
                <span class="plato__nombre">{{ $p->nombre_corto }}</span>
                <span class="plato__precio">Bs {{ dinero($p->precio) }}</span>
                <span class="plato__cant" hidden></span>
            </button>
            <input type="hidden" name="platos[{{ $p->id }}]" value="{{ $cantidad[$p->id] ?? 0 }}">
        @endforeach
    </div>

    <h2 class="subtitulo">Hamburguesas y salchipapas</h2>
    <div class="botones-grid">
        @foreach ($otros as $p)
            <button type="button" class="plato" data-id="{{ $p->id }}" data-precio="{{ dinero($p->precio) }}" data-nombre="{{ $p->nombre_corto }}">
                <span class="plato__nombre">{{ $p->nombre_corto }}</span>
                <span class="plato__precio">Bs {{ dinero($p->precio) }}</span>
                <span class="plato__cant" hidden></span>
            </button>
            <input type="hidden" name="platos[{{ $p->id }}]" value="{{ $cantidad[$p->id] ?? 0 }}">
        @endforeach
    </div>

    <section class="tarjeta" aria-live="polite">
        <h2 class="subtitulo">Pedido actual</h2>
        <div id="actual"></div>
        <div class="fila fila--total"><span>Subtotal</span><strong id="subtotal">Bs 0</strong></div>
        <p class="ayuda">Toque de nuevo un plato para sumar otro. Con "−" se quita uno.</p>
    </section>

    <div class="acciones">
        <button class="boton boton--bloque" type="submit">Siguiente: extras</button>
    </div>
</form>
@endsection
@push('scripts')
<script>
(function () {
    var botones = document.querySelectorAll('.plato');
    var lista = document.getElementById('actual');
    var sub = document.getElementById('subtotal');
    function entrada(id) { return document.querySelector('input[name="platos[' + id + ']"]'); }
    function pintar() {
        var total = 0, html = '';
        botones.forEach(function (b) {
            var n = parseInt(entrada(b.dataset.id).value, 10) || 0;
            var c = b.querySelector('.plato__cant');
            c.hidden = n === 0; c.textContent = n;
            b.classList.toggle('plato--activo', n > 0);
            if (n > 0) {
                var precio = parseFloat(b.dataset.precio);
                total += n * precio;
                html += '<div class="fila"><span>' + b.dataset.nombre + ' x' + n + '</span><span>Bs ' + (n * precio) +
                        ' <button type="button" class="menos" data-id="' + b.dataset.id + '" aria-label="Quitar uno">−</button></span></div>';
            }
        });
        lista.innerHTML = html || '<p class="ayuda">Todavía no hay platos.</p>';
        sub.textContent = 'Bs ' + total;
    }
    botones.forEach(function (b) {
        b.addEventListener('click', function () { var i = entrada(b.dataset.id); i.value = Math.min(50, (parseInt(i.value, 10) || 0) + 1); pintar(); });
    });
    lista.addEventListener('click', function (e) {
        if (e.target.classList.contains('menos')) { var i = entrada(e.target.dataset.id); i.value = Math.max(0, (parseInt(i.value, 10) || 0) - 1); pintar(); }
    });
    pintar();
})();
</script>
@endpush
