{{-- Parte del resumen que se vuelve a pedir cada 30 segundos. --}}
<div class="resumen">
    @foreach (['Ventas totales' => 'ventas', 'Efectivo' => 'efectivo', 'QR' => 'qr', 'Delivery (tarifas)' => 'delivery', 'Compras de bebidas' => 'compras'] as $titulo => $campo)
        <div class="resumen__dato"><small>{{ $titulo }}</small><strong>Bs {{ dinero($totales[$campo]) }}</strong></div>
    @endforeach
</div>

<p class="subtitulo">Pedidos del día: {{ $totales['pedidos'] }} · Pendientes: {{ $porEstado['pendiente'] ?? 0 }} · En preparación: {{ $porEstado['en_preparacion'] ?? 0 }}@if ($porEstado['anulado'] ?? 0) · Anulados: {{ $porEstado['anulado'] }}@endif</p>

<h2 class="subtitulo">Últimos pedidos</h2>
@if ($ultimos->isEmpty())
    <div class="tarjeta tarjeta--angosta vacio"><img src="{{ dibujo('olla') }}" alt="">Todavía no hay pedidos en esta jornada.</div>
@else
    <div class="tabla-ancha">
        <table class="tabla">
            <thead>
                <tr><th>N°</th><th>Hora</th><th>Canal</th><th>Entrega</th><th>Pago</th><th>Total</th><th>Estado</th></tr>
            </thead>
            <tbody>
                @foreach ($ultimos as $p)
                    <tr>
                        <td>@if (auth()->user()->tieneRol(\App\Models\Rol::PROPIETARIA))<a href="{{ route('historial.mostrar', $p) }}">{{ $p->id }}</a>@else{{ $p->id }}@endif</td>
                        <td>{{ $p->fecha_hora_pedido?->format('H:i') }}</td>
                        <td>{{ $p->canal_texto }}</td>
                        <td>{{ $p->entrega_texto }}</td>
                        <td>{{ \App\Models\Pedido::METODOS[$p->metodo_pago] ?? '—' }}</td>
                        <td>Bs {{ dinero($p->total) }}</td>
                        <td>{{ $p->estado_texto }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
