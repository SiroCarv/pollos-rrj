<?php

namespace App\Services;

use App\Models\ArqueoCaja;
use Illuminate\Support\Carbon;

/**
 * Fecha de trabajo: el negocio atiende de noche y puede pasar de la medianoche, por eso cada pedido, arqueo y compra
 * se asigna a la fecha en que empezó la jornada (no a la que marca el reloj). Con una caja abierta es la de esa caja.
 */
class Jornada
{
    /** Hora antes de la cual, sin una caja abierta, todavía es la jornada del día anterior. */
    public const HORA_CORTE = 6;

    public static function fechaTrabajo(?Carbon $ahora = null): Carbon
    {
        $abierta = ArqueoCaja::abierta();
        if ($abierta) {
            return $abierta->fecha_trabajo->copy()->startOfDay();
        }

        $ahora ??= now();

        return $ahora->hour < self::HORA_CORTE ? $ahora->copy()->subDay()->startOfDay() : $ahora->copy()->startOfDay();
    }
}
