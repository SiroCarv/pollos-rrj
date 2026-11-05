<?php

namespace Database\Seeders;

use App\Models\CompraProveedor;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use App\Models\ZonaDelivery;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Datos de DEMOSTRACIÓN para probar reportes y pantallas (5 jornadas de pedidos y compras de bebidas).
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
        $proveedor = Proveedor::first();

        for ($dia = 4; $dia >= 0; $dia--) {
            $fecha = Carbon::today()->subDays($dia);
            $cantidadPedidos = mt_rand(14, 22);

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
                $metodo = mt_rand(1, 100) <= 38 ? 'qr' : 'efectivo';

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

                $pedido = Pedido::create([
                    'usuario_id'         => $cajera->id,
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

            foreach ([['Coca-Cola 2 L', 12, 120], ['Fanta 2 L', 6, 54], ['Agua mineral 1 L', 12, 60]] as $k => [$nombre, $cant, $monto]) {
                if (($dia + $k) % 2 === 0) {
                    CompraProveedor::create(['proveedor_id' => $proveedor->id, 'usuario_id' => 1, 'fecha_trabajo' => $fecha->toDateString(),
                        'producto_descripcion' => $nombre, 'cantidad' => $cant, 'precio_unitario' => $monto / $cant, 'total' => $monto]);
                }
            }
        }
    }
}
