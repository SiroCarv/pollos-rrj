<?php

namespace App\Http\Controllers;

use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Services\Jornada;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Reportes del panel web: platos más vendidos (W05, RF-07.2) y horas de mayor demanda (W06, RF-07.3). */
class ReporteController extends Controller
{
    public function platos(Request $request): View
    {
        [$desde, $hasta] = $this->rango($request);

        $detalles = DetallePedido::with('producto.categoria')
            ->whereHas('pedido', fn ($q) => $q->whereBetween('fecha_trabajo', [$desde, $hasta])->where('pagado', true)->where('estado', '!=', 'anulado'))
            ->get();
        $fechas = Pedido::whereBetween('fecha_trabajo', [$desde, $hasta])->where('pagado', true)->where('estado', '!=', 'anulado')
            ->pluck('fecha_trabajo', 'id');

        $filas = [];
        for ($f = Carbon::parse($desde); $f->lte(Carbon::parse($hasta)); $f->addDay()) {
            $filas[$f->toDateString()] = ['Pollo' => 0, 'Salchipapa' => 0, 'Hamburguesa' => 0];
        }
        foreach ($detalles as $d) {
            $cat = $d->producto->categoria->nombre;
            $fecha = Carbon::parse($fechas[$d->pedido_id])->toDateString();
            if (isset($filas[$fecha][$cat])) {          // las categorías "Extra" no son platos
                $filas[$fecha][$cat] += $d->cantidad;
            }
        }

        $totales = ['Pollo' => 0, 'Salchipapa' => 0, 'Hamburguesa' => 0];
        foreach ($filas as $fila) {
            foreach ($fila as $cat => $n) {
                $totales[$cat] += $n;
            }
        }

        return view('reportes.platos', compact('filas', 'totales', 'desde', 'hasta'));
    }

    public function horas(Request $request): View
    {
        [$desde, $hasta] = $this->rango($request);

        $pedidos = Pedido::whereBetween('fecha_trabajo', [$desde, $hasta])->where('pagado', true)->where('estado', '!=', 'anulado')
            ->pluck('fecha_hora_pedido');

        $porHora = [];
        foreach ($pedidos as $fh) {
            $h = (int) Carbon::parse($fh)->format('G');
            $porHora[$h] = ($porHora[$h] ?? 0) + 1;
        }

        // Orden de la jornada nocturna: de las 12:00 del día hasta las 11:00 de la madrugada siguiente.
        $orden = array_merge(range(12, 23), range(0, 11));
        $horas = [];
        foreach ($orden as $h) {
            if (isset($porHora[$h])) {
                $horas[$h] = $porHora[$h];
            }
        }

        $mayor = $horas ? array_keys($horas, max($horas))[0] : null;

        return view('reportes.horas', ['horas' => $horas, 'mayor' => $mayor, 'max' => $horas ? max($horas) : 0, 'desde' => $desde, 'hasta' => $hasta]);
    }

    /** Rango de fechas de trabajo elegido (por defecto, los últimos 7 días hasta la jornada en curso). */
    private function rango(Request $request): array
    {
        $datos = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ], ['hasta.after_or_equal' => 'La fecha "Hasta" no puede ser anterior a "Desde".']);

        $hasta = $datos['hasta'] ?? Jornada::fechaTrabajo()->toDateString();
        $desde = $datos['desde'] ?? Carbon::parse($hasta)->subDays(6)->toDateString();

        // Límite para no armar tablas gigantes: 92 días.
        if (Carbon::parse($desde)->diffInDays(Carbon::parse($hasta)) > 92) {
            $desde = Carbon::parse($hasta)->subDays(92)->toDateString();
        }

        return [$desde, $hasta];
    }
}
