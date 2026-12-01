<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\Jornada;
use App\Services\Reportes;
use Illuminate\View\View;

/**
 * Resumen del día (W02; CU-08, SCRUM-27, RF-07.4): ventas, efectivo, QR, delivery y compras de bebidas de la jornada.
 * La página pide sus datos de nuevo cada 30 segundos (RNF-03).
 */
class ResumenController extends Controller
{
    public const CADA_SEGUNDOS = 30;

    public function __construct(private Reportes $reportes)
    {
    }

    public function index(): View
    {
        return view('resumen.index', $this->datosDelDia() + ['cada' => self::CADA_SEGUNDOS]);
    }

    /** Solo la parte que cambia, para la actualización automática. */
    public function datos(): View
    {
        return view('resumen._datos', $this->datosDelDia());
    }

    private function datosDelDia(): array
    {
        $fecha = Jornada::fechaTrabajo();
        $delDia = Pedido::whereDate('fecha_trabajo', $fecha->toDateString());

        return [
            'fecha'    => $fecha,
            'totales'  => Reportes::sumar($this->reportes->totalesPorFecha($fecha, $fecha)),
            'porEstado' => (clone $delDia)->toBase()->selectRaw('estado, count(*) as n')->groupBy('estado')->pluck('n', 'estado'),
            'ultimos'  => (clone $delDia)->orderByDesc('id')->limit(5)->get(),
        ];
    }
}
