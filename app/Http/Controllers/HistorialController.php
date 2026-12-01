<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\Caja;
use App\Services\CalculadoraPedido;
use App\Services\Jornada;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/** Historial de pedidos del panel con su resumen y el detalle de cada uno (W03 y W04, SCRUM-28 y SCRUM-57). */
class HistorialController extends Controller
{
    private const POR_PAGINA = 7;   // como en W03

    /** Lista filtrada por rango de fechas de trabajo (por defecto, la jornada de hoy), canal y método de pago. */
    public function index(Request $request): View
    {
        $hoy = Jornada::fechaTrabajo()->toDateString();

        $validador = Validator::make($request->query(), [
            'desde'  => ['nullable', 'date_format:Y-m-d'],
            'hasta'  => ['nullable', 'date_format:Y-m-d'],
            'canal'  => ['nullable', 'in:' . implode(',', array_keys(Pedido::CANALES))],
            'metodo' => ['nullable', 'in:' . implode(',', array_keys(Pedido::METODOS))],
        ], [
            'desde.date_format' => 'La fecha "Desde" no es válida.',
            'hasta.date_format' => 'La fecha "Hasta" no es válida.',
            'canal.in'          => 'Ese canal no existe.',
            'metodo.in'         => 'Ese método de pago no existe.',
        ]);

        // Los filtros que no sirven se ignoran y se muestra el aviso.
        $validos = $validador->fails() ? array_diff_key($request->query(), $validador->errors()->toArray()) : $request->query();
        $filtros = [
            'desde'  => ($validos['desde'] ?? null) ?: (($validos['hasta'] ?? null) ?: $hoy),
            'hasta'  => ($validos['hasta'] ?? null) ?: $hoy,
            'canal'  => $validos['canal'] ?? null,
            'metodo' => $validos['metodo'] ?? null,
        ];
        if ($filtros['desde'] > $filtros['hasta']) {
            $validador->errors()->add('desde', 'La fecha "Desde" no puede ser posterior a "Hasta".');
            $filtros['hasta'] = $filtros['desde'];
        }

        $consulta = Pedido::query()
            ->whereDate('fecha_trabajo', '>=', $filtros['desde'])
            ->whereDate('fecha_trabajo', '<=', $filtros['hasta'])
            ->when($filtros['canal'], fn ($q, $canal) => $q->where('tipo_pedido', $canal))
            ->when($filtros['metodo'], fn ($q, $metodo) => $q->where('metodo_pago', $metodo));

        // Los anulados se listan, pero no suman: ese dinero se devolvió (RF-02.5).
        $resumen = (clone $consulta)->where('estado', '!=', 'anulado')->toBase()
            ->selectRaw('count(*) as pedidos, coalesce(sum(total), 0) as total, coalesce(sum(monto_efectivo), 0) as efectivo, coalesce(sum(monto_qr), 0) as qr')
            ->first();

        return view('historial.index', [
            'filtros' => $filtros,
            'resumen' => $resumen,
            'pedidos' => $consulta->orderByDesc('fecha_trabajo')->orderByDesc('id')->paginate(self::POR_PAGINA)->withQueryString(),
        ])->withErrors($validador->errors());
    }

    /** Detalle completo de un pedido: datos, cobro y productos. */
    public function mostrar(Request $request, Pedido $pedido): View
    {
        $pedido->load(['detalles.producto', 'zona', 'billetes', 'usuario']);

        $lluvia = $pedido->hay_lluvia ? min((float) ($pedido->zona?->recargo_lluvia ?? 1), (float) $pedido->costo_delivery) : 0.0;

        return view('historial.mostrar', [
            'pedido'  => $pedido,
            'lineas'  => $pedido->detalles->map(fn ($d) => [
                'nombre'   => CalculadoraPedido::nombreLinea($d->producto, (bool) $d->pura_papa, (bool) $d->puro_arroz),
                'cantidad' => (int) $d->cantidad,
                'subtotal' => (float) $d->subtotal,
            ]),
            'lluvia'  => $lluvia,
            'tarifa'  => (float) $pedido->costo_delivery - $lluvia,
            // "1 de Bs 50 y 1 de Bs 20"
            'billetes' => $pedido->billetes
                ->map(fn ($b) => $b->cantidad . ' de ' . Caja::etiqueta((int) round((float) $b->denominacion * 100)))
                ->join(', ', ' y '),
            'filtros'  => $request->only(['desde', 'hasta', 'canal', 'metodo', 'page']),
        ]);
    }
}
