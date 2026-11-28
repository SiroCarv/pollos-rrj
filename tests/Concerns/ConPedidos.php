<?php

namespace Tests\Concerns;

use App\Models\ArqueoCaja;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\ZonaDelivery;
use App\Services\Caja;

/** Ayudas para las pruebas: iniciar sesión en la API y armar el pedido de los mockups. */
trait ConPedidos
{
    protected const CLAVE = 'Rrj2026*';

    /** Abre una caja (sin una caja abierta no se registran ventas). Las claves del conteo van en centavos. */
    protected function abrirCaja(array $conteo = [20000 => 1], string $usuario = 'caja1'): ArqueoCaja
    {
        return app(Caja::class)->abrir(Usuario::where('usuario', $usuario)->firstOrFail(), $conteo);
    }

    /** Inicia sesión por la API y deja el token para las siguientes llamadas. */
    protected function apiComo(string $usuario): static
    {
        $r = $this->postJson('/api/login', ['usuario' => $usuario, 'password' => self::CLAVE, 'dispositivo' => 'prueba'])->assertOk();

        return $this->withToken($r->json('token'));
    }

    protected function idProducto(string $nombre): int
    {
        return Producto::where('nombre', $nombre)->value('id');
    }

    /** Cuerpo del pedido de los mockups: pierna (pura papa) + pecho + salchipapa + salsa extra, delivery a Viana con lluvia. */
    protected function cuerpoMockup(array $cambios = []): array
    {
        return array_merge([
            'platos' => [
                ['producto_id' => $this->idProducto('Pollo económico pierna'), 'cantidad' => 1, 'pura_papa' => 1],
                ['producto_id' => $this->idProducto('Pollo económico pecho'), 'cantidad' => 1],
                ['producto_id' => $this->idProducto('Salchipapa'), 'cantidad' => 1],
            ],
            'extras'       => [['producto_id' => $this->idProducto('Salsa extra'), 'cantidad' => 1]],
            'tipo_pedido'  => 'whatsapp',
            'tipo_entrega' => 'delivery',
            'zona_id'      => ZonaDelivery::where('nombre', 'Viana')->value('id'),
            'lluvia'       => true,
            'metodo_pago'  => 'efectivo',
            'billetes'     => [10000 => 1],     // un billete de Bs 100 (denominación en centavos)
        ], $cambios);
    }

    /** Registra y cobra el pedido de los mockups por la API (requiere sesión de cajera o propietaria). */
    protected function pedidoDelMockup(array $cambios = []): Pedido
    {
        $r = $this->postJson('/api/pedidos', $this->cuerpoMockup($cambios))->assertCreated();

        return Pedido::findOrFail($r->json('id'));
    }
}
