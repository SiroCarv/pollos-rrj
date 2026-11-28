<?php

namespace App\Http\Controllers;

use App\Services\Jornada;
use App\Services\Reportes;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as Validador;
use Illuminate\View\View;

/** Reportes del panel: platos más vendidos (W05, SCRUM-22) y horas de mayor demanda (W06, SCRUM-33). */
class ReporteController extends Controller
{
    /** Días que abarca el reporte cuando todavía no se eligió un rango. */
    private const DIAS_INICIALES = 7;

    /** Rango máximo, para que la tabla siga siendo legible. */
    private const DIAS_MAXIMOS = 92;

    public function platos(Request $request, Reportes $reportes): View
    {
        [$desde, $hasta, $validador] = $this->rango($request);
        $dias = $reportes->platosPorDia($desde, $hasta);

        $totales = [];
        foreach (Reportes::CATEGORIAS as $c) {
            $totales[$c] = $dias->sum($c);
        }

        return view('reportes.platos', [
            'desde'      => $desde,
            'hasta'      => $hasta,
            'hoy'        => Jornada::fechaTrabajo()->toDateString(),
            'categorias' => Reportes::CATEGORIAS,
            'dias'       => $dias,
            'totales'    => $totales,
        ])->withErrors($validador);
    }

    public function horas(Request $request, Reportes $reportes): View
    {
        [$desde, $hasta, $validador] = $this->rango($request);
        $horas = $reportes->pedidosPorHora($desde, $hasta);
        $maximo = $horas->max() ?? 0;

        return view('reportes.horas', [
            'desde'  => $desde,
            'hasta'  => $hasta,
            'horas'  => $horas,
            'maximo' => $maximo,
            // Si hay empate se nombran todas las horas con ese máximo.
            'picos'  => $maximo > 0 ? $horas->filter(fn (int $n) => $n === $maximo)->keys() : collect(),
        ])->withErrors($validador);
    }

    /**
     * Lee ?desde=&hasta= (por defecto, los últimos 7 días). Si el rango no sirve se muestran los valores
     * por defecto con el mensaje, sin redirigir.
     *
     * @return array{0: Carbon, 1: Carbon, 2: Validador}
     */
    private function rango(Request $request): array
    {
        $hasta = Jornada::fechaTrabajo();
        $desde = $hasta->copy()->subDays(self::DIAS_INICIALES - 1);

        $validador = Validator::make($request->query(), [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'desde.date_format' => 'La fecha "Desde" no es válida.',
            'hasta.date_format' => 'La fecha "Hasta" no es válida.',
        ]);

        if ($validador->passes()) {
            $h = $request->query('hasta') ? Carbon::parse($request->query('hasta'))->startOfDay() : $hasta;
            $d = $request->query('desde') ? Carbon::parse($request->query('desde'))->startOfDay()
                : $h->copy()->subDays(self::DIAS_INICIALES - 1);

            if ($d->gt($h)) {
                $validador->errors()->add('desde', 'La fecha "Desde" no puede ser posterior a "Hasta".');
            } elseif ($d->diffInDays($h) >= self::DIAS_MAXIMOS) {
                $validador->errors()->add('desde', 'Elija un rango de hasta 3 meses.');
            } else {
                [$desde, $hasta] = [$d, $h];
            }
        }

        return [$desde, $hasta, $validador];
    }
}
