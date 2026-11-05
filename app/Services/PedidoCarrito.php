<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\ZonaDelivery;

/**
 * Pedido en armado (los 4 pasos de "Nuevo pedido"). Se guarda en la sesión y recién se escribe
 * en la base de datos al cobrar (CU-11). El total siempre lo calcula el sistema (RNF-01).
 *
 * Estructura en sesión:
 *   platos[producto_id] = cantidad        pura_papa[producto_id] = unidades con pura papa
 *   extras[producto_id] = cantidad        tipo_pedido, tipo_entrega, zona_id, lluvia, cliente_nombre, cliente_telefono
 */
class PedidoCarrito
{
    public const CLAVE = 'pedido_en_armado';
    public const PURA_PAPA = 'Pura papa (recargo)';

    public function datos(): array
    {
        return session(self::CLAVE, []);
    }

    public function guardar(array $nuevos): void
    {
        session([self::CLAVE => array_merge($this->datos(), $nuevos)]);
    }

    public function vaciar(): void
    {
        session()->forget(self::CLAVE);
    }

    public function esDelivery(): bool
    {
        return ($this->datos()['tipo_entrega'] ?? null) === 'delivery';
    }

    /** Calcula las líneas, el subtotal, la tarifa de la moto, el recargo de lluvia y el total. */
    public function calcular(): array
    {
        $d = $this->datos();
        $platos = $d['platos'] ?? [];
        $extras = $d['extras'] ?? [];
        $puraPapa = $d['pura_papa'] ?? [];

        $productos = Producto::with('categoria')->whereIn('id', array_merge(array_keys($platos), array_keys($extras)))->get()->keyBy('id');
        $recargoPapa = (float) (Producto::where('nombre', self::PURA_PAPA)->value('precio') ?? 1);

        $lineas = [];
        $platosSubtotal = 0.0;
        foreach ($platos as $id => $cantidad) {
            $p = $productos[$id] ?? null;
            if (! $p || $cantidad < 1) {
                continue;
            }
            $conPapa = $p->categoria->nombre === 'Pollo' ? min((int) ($puraPapa[$id] ?? 0), $cantidad) : 0;
            $sinPapa = $cantidad - $conPapa;

            if ($sinPapa > 0) {
                $lineas[] = $this->linea($p, $sinPapa, (float) $p->precio, false);
            }
            if ($conPapa > 0) {
                $lineas[] = $this->linea($p, $conPapa, (float) $p->precio + $recargoPapa, true);
            }
            $platosSubtotal += $cantidad * (float) $p->precio + $conPapa * $recargoPapa;
        }

        $extrasSubtotal = 0.0;
        foreach ($extras as $id => $cantidad) {
            $p = $productos[$id] ?? null;
            if (! $p || $cantidad < 1) {
                continue;
            }
            $lineas[] = $this->linea($p, (int) $cantidad, (float) $p->precio, false);
            $extrasSubtotal += $cantidad * (float) $p->precio;
        }

        $subtotal = $platosSubtotal + $extrasSubtotal;

        $zona = null;
        $tarifa = 0.0;
        $recargo = 0.0;
        if ($this->esDelivery() && ! empty($d['zona_id'])) {
            $zona = ZonaDelivery::find($d['zona_id']);
            if ($zona) {
                $tarifa = (float) $zona->tarifa_base;
                $recargo = ! empty($d['lluvia']) ? (float) $zona->recargo_lluvia : 0.0;
            }
        }

        return [
            'lineas'         => $lineas,
            'platos'         => $platosSubtotal,
            'extras'         => $extrasSubtotal,
            'subtotal'       => $subtotal,
            'zona'           => $zona,
            'tarifa'         => $tarifa,
            'recargo'        => $recargo,
            'costo_delivery' => $tarifa + $recargo,
            'total'          => $subtotal + $tarifa + $recargo,
        ];
    }

    private function linea(Producto $p, int $cantidad, float $unitario, bool $puraPapa): array
    {
        return [
            'producto_id'     => $p->id,
            'nombre'          => $p->nombre_corto . ($puraPapa ? ' (pura papa)' : ''),
            'cantidad'        => $cantidad,
            'pura_papa'       => $puraPapa,
            'precio_unitario' => $unitario,
            'subtotal'        => $cantidad * $unitario,
        ];
    }
}
