<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\Pedido;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reportes de la propietaria por rango de fechas de trabajo (CU-06 y CU-07). Solo cuentan los pedidos cobrados.
 */
class Reportes
{
    /** Categorías del reporte de platos, en el orden de las columnas. */
    public const CATEGORIAS = ['Pollo', 'Salchipapa', 'Hamburguesa'];

    /**
     * Cantidad vendida de cada categoría por fecha de trabajo (SCRUM-22). Incluye los días sin ventas.
     *
     * @return Collection<string, array<string, int>> "2026-11-05" => ['Pollo' => 36, 'Salchipapa' => 14, 'Hamburguesa' => 9]
     */
    public function platosPorDia(Carbon $desde, Carbon $hasta): Collection
    {
        $dias = collect();
        for ($d = $desde->copy(); $d->lte($hasta); $d->addDay()) {
            $dias[$d->toDateString()] = array_fill_keys(self::CATEGORIAS, 0);
        }

        $filas = DetallePedido::query()
            ->join('pedido', 'pedido.id', '=', 'detalle_pedido.pedido_id')
            ->join('producto', 'producto.id', '=', 'detalle_pedido.producto_id')
            ->join('categoria_producto', 'categoria_producto.id', '=', 'producto.categoria_id')
            ->where('pedido.pagado', true)
            ->whereDate('pedido.fecha_trabajo', '>=', $desde->toDateString())
            ->whereDate('pedido.fecha_trabajo', '<=', $hasta->toDateString())
            ->whereIn('categoria_producto.nombre', self::CATEGORIAS)
            ->groupBy('pedido.fecha_trabajo', 'categoria_producto.nombre')
            ->selectRaw('pedido.fecha_trabajo as fecha, categoria_producto.nombre as categoria, sum(detalle_pedido.cantidad) as cantidad')
            ->toBase()
            ->get();

        foreach ($filas as $f) {
            $fecha = substr($f->fecha, 0, 10);
            $dia = $dias[$fecha];
            $dia[$f->categoria] += (int) $f->cantidad;
            $dias[$fecha] = $dia;
        }

        return $dias;
    }

    /**
     * Cantidad de pedidos por hora de registro (SCRUM-33), en el orden de la jornada (de la mañana a la madrugada):
     * desde la primera hasta la última hora con pedidos.
     *
     * @return Collection<int, int> 18 => 12, 19 => 31, ..., 0 => 4
     */
    public function pedidosPorHora(Carbon $desde, Carbon $hasta): Collection
    {
        $conteo = Pedido::query()
            ->where('pagado', true)
            ->whereDate('fecha_trabajo', '>=', $desde->toDateString())
            ->whereDate('fecha_trabajo', '<=', $hasta->toDateString())
            ->pluck('fecha_hora_pedido')
            ->countBy(fn ($momento) => Carbon::parse($momento)->hour);

        if ($conteo->isEmpty()) {
            return collect();
        }

        // La jornada empieza a las 6:00, así que las 00:00 van después de las 23:00.
        $posiciones = $conteo->keys()->map(fn (int $h) => ($h - Jornada::HORA_CORTE + 24) % 24);

        return collect(range($posiciones->min(), $posiciones->max()))
            ->mapWithKeys(function (int $p) use ($conteo) {
                $hora = ($p + Jornada::HORA_CORTE) % 24;

                return [$hora => $conteo->get($hora, 0)];
            });
    }
}
