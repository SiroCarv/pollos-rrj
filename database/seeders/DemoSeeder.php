<?php

namespace Database\Seeders;

use App\Models\ArqueoCaja;
use App\Models\CompraProveedor;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use App\Models\ZonaDelivery;
use App\Services\Caja;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Datos de DEMOSTRACIÓN para probar la app (5 jornadas de pedidos ya cobrados, cada una con su caja cerrada).
 * No se ejecuta con db:seed normal. Uso:  php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $cajera = Usuario::where('usuario', 'caja1')->firstOrFail();
        $platos = Producto::whereHas('categoria', fn ($q) => $q->whereIn('nombre', ['Pollo', 'Hamburguesa', 'Salchipapa']))->get();
        $zonas = ZonaDelivery::all();

        for ($dia = 4; $dia >= 0; $dia--) {
            $fecha = Carbon::today()->subDays($dia);
            $cantidadPedidos = mt_rand(14, 22);
            $caja = null;

            for ($i = 0; $i < $cantidadPedidos; $i++) {
                // Horas de la noche con más movimiento a las 20:00 y 21:00
                $hora = [18, 19, 19, 20, 20, 20, 21, 21, 22, 23][mt_rand(0, 9)];
                $momento = $fecha->copy()->setTime($hora, mt_rand(0, 59));
                if ($momento->isFuture()) {                       // la jornada de hoy solo tiene pedidos ya ocurridos
                    continue;
                }
                $delivery = mt_rand(1, 100) <= 30;
                $zona = $delivery ? $zonas->random() : null;
                $lluvia = $delivery && mt_rand(1, 100) <= 20;
                $azar = mt_rand(1, 100);
                $metodo = $azar <= 33 ? 'qr' : ($azar <= 43 ? 'mixto' : 'efectivo');

                $lineas = [];
                $subtotal = 0;
                foreach ($platos->random(mt_rand(1, 3)) as $p) {
                    $cant = mt_rand(1, 2);
                    $lineas[] = [$p, $cant];
                    $subtotal += $cant * $p->precio;
                }
                $costo = $zona ? $zona->tarifa_base + ($lluvia ? $zona->recargo_lluvia : 0) : 0;
                $total = $subtotal + $costo;
                $recibido = $metodo === 'efectivo' ? ceil($total / 10) * 10 : null;
                $enEfectivo = match ($metodo) {
                    'efectivo' => $total,
                    'qr'       => 0,
                    default    => floor($total / 20) * 10 ?: 5,     // pago mixto: una parte en efectivo
                };

                $caja ??= ArqueoCaja::create([
                    'usuario_id'          => $cajera->id,
                    'fecha_trabajo'       => $fecha->toDateString(),
                    'estado'              => ArqueoCaja::ABIERTA,
                    'fecha_hora_apertura' => $fecha->copy()->setTime(17, 45),
                    'caja_inicial'        => 200,
                ]);

                $pedido = Pedido::create([
                    'usuario_id'         => $cajera->id,
                    'arqueo_caja_id'     => $caja->id,
                    'monto_efectivo'     => $enEfectivo,
                    'monto_qr'           => $total - $enEfectivo,
                    'tipo_pedido'        => ['presencial', 'presencial', 'telefono', 'whatsapp'][mt_rand(0, 3)],
                    'tipo_entrega'       => $delivery ? 'delivery' : ['llevar', 'mesa'][mt_rand(0, 1)],
                    'zona_delivery_id'   => $zona?->id,
                    'hay_lluvia'         => $lluvia,
                    'costo_delivery'     => $costo,
                    'pagado'             => true,
                    'metodo_pago'        => $metodo,
                    'fecha_hora_pago'    => $momento,
                    'monto_recibido'     => $recibido,
                    'cambio'             => $recibido ? $recibido - $total : null,
                    'estado'             => ($dia > 0 || $momento->lt(now()->subMinutes(45))) ? 'entregado' : 'pendiente',
                    'subtotal'           => $subtotal,
                    'total'              => $total,
                    'fecha_trabajo'      => $fecha->toDateString(),
                    'fecha_hora_pedido'  => $momento,
                ]);
                foreach ($lineas as [$p, $cant]) {
                    DetallePedido::create(['pedido_id' => $pedido->id, 'producto_id' => $p->id, 'cantidad' => $cant, 'pura_papa' => false,
                        'precio_unitario' => $p->precio, 'subtotal' => $cant * $p->precio]);
                }
            }

            if ($caja) {
                $this->cerrar($caja, $cajera, $fecha, $dia);
            }
        }

        $this->compras();
    }

    /** Compras de bebidas de ejemplo (W09). */
    private function compras(): void
    {
        $proveedor = Proveedor::firstOrCreate(['nombre' => 'Distribuidora de bebidas']);
        $duena = Usuario::where('usuario', 'admin')->firstOrFail();

        // [hace cuántos días, producto, cantidad, monto]
        foreach ([[2, 'Coca-Cola 2 L', 12, 120], [1, 'Fanta 2 L', 6, 54], [0, 'Agua mineral 1 L', 12, 60], [0, 'Coca-Cola 2 L', 12, 120]] as [$dia, $producto, $cantidad, $monto]) {
            CompraProveedor::create([
                'proveedor_id'         => $proveedor->id,
                'usuario_id'           => $duena->id,
                'fecha_trabajo'        => Carbon::today()->subDays($dia)->toDateString(),
                'producto_descripcion' => $producto,
                'cantidad'             => $cantidad,
                'precio_unitario'      => round($monto / $cantidad, 2),
                'total'                => $monto,
            ]);
        }
    }

    /** Cierra la caja de demostración; en una faltan Bs 5: la cierra la propietaria escribiendo el motivo. */
    private function cerrar(ArqueoCaja $caja, Usuario $cajera, Carbon $fecha, int $dia): void
    {
        $servicio = app(Caja::class);
        $m = $servicio->movimientos($caja);
        $contado = (int) round(($m['efectivo_esperado'] - ($dia === 2 ? 5 : 0)) * 100);

        $conteo = [];
        foreach (Caja::DENOMINACIONES as $d) {
            $conteo[$d] = intdiv($contado, $d);
            $contado %= $d;
        }
        $falta = $dia === 2;
        $quien = $falta ? Usuario::where('usuario', 'admin')->firstOrFail() : $cajera;
        $servicio->cerrar($caja, $quien, $conteo, $m['ingresos_qr'], $falta ? 'Faltaron Bs 5 al contar (dato de demostración).' : null);

        $cierre = $fecha->copy()->setTime(23, 58);
        $caja->refresh()->update(['fecha_hora_cierre' => $cierre->isFuture() ? now() : $cierre]);
    }
}
