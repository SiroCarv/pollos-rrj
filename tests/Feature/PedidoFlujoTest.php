<?php

namespace Tests\Feature;

use App\Models\ArqueoCaja;
use App\Models\CompraProveedor;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\ZonaDelivery;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pruebas de los sprints 1 a 4: pedido, extras, delivery, cobro, cocina, arqueo, compras y reportes.
 * Ejecutar con:  php artisan test --filter=PedidoFlujoTest
 */
class PedidoFlujoTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'Rrj2026*';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function como(string $usuario): static
    {
        return $this->actingAs(Usuario::where('usuario', $usuario)->firstOrFail());
    }

    private function id(string $nombre): int
    {
        return Producto::where('nombre', $nombre)->value('id');
    }

    /** Arma y cobra el pedido de los mockups: pierna(pura papa) + pecho + salchipapa + salsa extra, WhatsApp, delivery a Viana con lluvia. */
    private function pedidoDelMockup(string $metodo = 'efectivo', ?float $billete = 100): Pedido
    {
        $this->post('/pedidos/nuevo/platos', ['platos' => [
            $this->id('Pollo económico pierna') => 1, $this->id('Pollo económico pecho') => 1, $this->id('Salchipapa') => 1,
        ]])->assertRedirect('/pedidos/nuevo/extras');
        $this->post('/pedidos/nuevo/extras', [
            'pura_papa' => [$this->id('Pollo económico pierna') => 1],
            'extras'    => [$this->id('Salsa extra') => 1],
        ])->assertRedirect('/pedidos/nuevo/canal');
        $this->post('/pedidos/nuevo/canal', ['tipo_pedido' => 'whatsapp', 'tipo_entrega' => 'delivery'])->assertRedirect('/pedidos/nuevo/delivery');
        $this->post('/pedidos/nuevo/delivery', ['zona_id' => ZonaDelivery::where('nombre', 'Viana')->value('id'), 'lluvia' => 1])->assertRedirect('/pedidos/nuevo/resumen');
        $this->get('/pedidos/nuevo/resumen')->assertOk()->assertSee('Bs 67');

        $this->post('/pedidos/nuevo/cobro', ['metodo_pago' => $metodo, 'monto_recibido' => $billete]);

        return Pedido::latest('id')->firstOrFail();
    }

    // ---------- Sprint 1 y 2: pedido, extras ----------

    public function test_pedido_calcula_platos_pura_papa_extras_delivery_y_lluvia(): void
    {
        $this->como('caja1');
        $pedido = $this->pedidoDelMockup();

        $this->assertEquals(58, $pedido->subtotal);          // 18+1 + 20 + 16 + 3
        $this->assertEquals(9, $pedido->costo_delivery);     // moto Viana 8 + lluvia 1
        $this->assertEquals(67, $pedido->total);
        $this->assertEquals(33, $pedido->cambio);            // billete 100 - 67
        $this->assertEquals('pendiente', $pedido->estado);
        $this->assertTrue($pedido->hay_lluvia);
        $this->assertCount(4, $pedido->detalles);            // pierna con pura papa, pecho, salchipapa, salsa
        $this->assertTrue($pedido->detalles->contains(fn ($d) => $d->pura_papa && $d->precio_unitario == 19));
    }

    public function test_la_pura_papa_solo_se_aplica_al_pollo_economico(): void
    {
        $this->como('caja1');
        $s = $this->id('Salchipapa');
        $this->post('/pedidos/nuevo/platos', ['platos' => [$s => 2]]);
        $this->post('/pedidos/nuevo/extras', ['pura_papa' => [$s => 2]]);
        $this->post('/pedidos/nuevo/canal', ['tipo_pedido' => 'presencial', 'tipo_entrega' => 'llevar']);
        $this->post('/pedidos/nuevo/cobro', ['metodo_pago' => 'qr']);

        $this->assertEquals(32, Pedido::first()->total);
    }

    public function test_no_se_puede_continuar_sin_platos(): void
    {
        $this->como('caja1');
        $this->post('/pedidos/nuevo/platos', ['platos' => [$this->id('Salchipapa') => 0]])->assertSessionHasErrors('platos');
        $this->get('/pedidos/nuevo/canal')->assertRedirect('/pedidos/nuevo/platos');
    }

    public function test_delivery_sin_barrio_no_continua(): void
    {
        $this->como('caja1');
        $this->post('/pedidos/nuevo/platos', ['platos' => [$this->id('Hamburguesa') => 1]]);
        $this->post('/pedidos/nuevo/canal', ['tipo_pedido' => 'telefono', 'tipo_entrega' => 'delivery']);

        $this->post('/pedidos/nuevo/delivery', [])->assertSessionHasErrors('zona_id');
        $this->get('/pedidos/nuevo/resumen')->assertRedirect('/pedidos/nuevo/delivery');
    }

    // ---------- Sprint 3: cobro ----------

    public function test_cobro_en_efectivo_exige_billete_suficiente(): void
    {
        $this->como('caja1');
        $this->post('/pedidos/nuevo/platos', ['platos' => [$this->id('Hamburguesa') => 1]]);
        $this->post('/pedidos/nuevo/canal', ['tipo_pedido' => 'presencial', 'tipo_entrega' => 'mesa']);

        $this->post('/pedidos/nuevo/cobro', ['metodo_pago' => 'efectivo', 'monto_recibido' => 10])->assertSessionHasErrors('monto_recibido');
        $this->assertEquals(0, Pedido::count());

        $this->post('/pedidos/nuevo/cobro', ['metodo_pago' => 'efectivo', 'monto_recibido' => 20]);
        $this->assertEquals(3, Pedido::first()->cambio);
    }

    public function test_cobro_por_qr_solo_registra_el_pago(): void
    {
        $this->como('caja1');
        $pedido = $this->pedidoDelMockup('qr', null);

        $this->assertEquals('qr', $pedido->metodo_pago);
        $this->assertNull($pedido->cambio);
        $this->assertTrue($pedido->pagado);
    }

    // ---------- Sprint 2: cocina ----------

    public function test_cocina_ve_la_cola_por_hora_de_llegada_y_cambia_el_estado(): void
    {
        $this->como('caja1');
        $primero = $this->pedidoDelMockup();
        $primero->update(['fecha_hora_pedido' => now()->subMinutes(20)]);
        $segundo = $this->pedidoDelMockup();

        $this->como('cocina1');
        $this->get('/cocina')->assertOk()->assertSeeInOrder(['N° ' . $primero->id, 'N° ' . $segundo->id]);

        $this->post("/cocina/{$primero->id}/listo")->assertSessionHasErrors('estado');   // no se puede saltar la preparación
        $this->post("/cocina/{$primero->id}/iniciar")->assertRedirect();
        $this->assertEquals('en_preparacion', $primero->fresh()->estado);
        $this->post("/cocina/{$primero->id}/listo")->assertRedirect('/cocina');
        $this->assertEquals('listo', $primero->fresh()->estado);
        $this->get('/cocina')->assertDontSee('cocina/' . $primero->id . '"', false);
    }

    public function test_la_cajera_solo_entrega_lo_que_cocina_marco_listo(): void
    {
        $this->como('caja1');
        $pedido = $this->pedidoDelMockup();

        $this->post("/pedidos/{$pedido->id}/entregar")->assertSessionHasErrors('estado');
        $pedido->update(['estado' => 'listo']);
        $this->post("/pedidos/{$pedido->id}/entregar")->assertRedirect();
        $this->assertEquals('entregado', $pedido->fresh()->estado);
    }

    // ---------- Sprint 3: arqueo ----------

    public function test_arqueo_calcula_esperado_sin_delivery_y_detecta_faltante(): void
    {
        $this->como('admin');
        $this->post('/caja/abrir', ['caja_inicial' => 200])->assertRedirect('/caja');

        $this->pedidoDelMockup('efectivo', 100);   // 67 en efectivo, de los cuales 9 son delivery
        $this->pedidoDelMockup('qr', null);        // 67 por QR, 9 de delivery

        // Esperado = 200 + (67 - 9) = 258. Se cuentan 250: faltan 8.
        $this->post('/caja/conteo', ['conteo' => ['200' => 1, '50' => 1]])->assertRedirect('/caja/resultado');
        $arqueo = ArqueoCaja::abierta();
        $this->assertEquals(250, $arqueo->efectivo_contado);
        $this->assertEquals(-8, $arqueo->diferencia);
        $this->assertEquals(67, $arqueo->total_qr_sistema);
        $this->assertEquals(9, $arqueo->total_delivery_qr);
        $this->assertEquals(134, $arqueo->total_ventas_sistema);

        $this->get('/caja/resultado')->assertOk()->assertSee('FALTANTE: Bs 8');
        $this->post('/caja/cerrar')->assertRedirect('/caja');
        $this->assertNull(ArqueoCaja::abierta());
    }

    public function test_los_pedidos_toman_la_fecha_de_trabajo_de_la_jornada_abierta(): void
    {
        $this->como('admin');
        $this->post('/caja/abrir', ['caja_inicial' => 100]);
        $this->travel(5)->hours();   // aunque pase el tiempo, sigue la jornada abierta
        $pedido = $this->pedidoDelMockup();

        $this->assertEquals(ArqueoCaja::abierta()->fecha_trabajo->toDateString(), $pedido->fecha_trabajo->toDateString());
    }

    public function test_sin_jornada_abierta_la_madrugada_pertenece_al_dia_anterior(): void
    {
        $this->como('caja1');
        $this->travelTo(now()->setTime(1, 0));
        $pedido = $this->pedidoDelMockup();

        $this->assertEquals(now()->subDay()->toDateString(), $pedido->fecha_trabajo->toDateString());
    }

    // ---------- Sprint 4: compras y reportes ----------

    public function test_compra_de_bebidas_se_guarda_con_precio_unitario(): void
    {
        $this->como('admin');
        $this->post('/compras', [
            'proveedor_id' => 1, 'producto_descripcion' => 'Coca-Cola 2 L', 'cantidad' => 12, 'total' => 120, 'fecha_trabajo' => now()->toDateString(),
        ])->assertRedirect('/compras');

        $c = CompraProveedor::first();
        $this->assertEquals(10, $c->precio_unitario);
        $this->get('/compras')->assertOk()->assertSee('Coca-Cola 2 L')->assertSee('Bs 120');
    }

    public function test_compra_invalida_se_rechaza(): void
    {
        $this->como('admin');
        $this->post('/compras', ['proveedor_id' => 1, 'producto_descripcion' => '', 'cantidad' => 0, 'total' => -5, 'fecha_trabajo' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['producto_descripcion', 'cantidad', 'total', 'fecha_trabajo']);
        $this->assertEquals(0, CompraProveedor::count());
    }

    public function test_reportes_de_platos_y_de_horas(): void
    {
        $this->como('caja1');
        $this->pedidoDelMockup();   // 1 pollo (pierna) + 1 pollo (pecho) + 1 salchipapa
        $this->pedidoDelMockup();

        $this->como('admin');
        $this->get('/reportes/platos')->assertOk()->assertSee('Total del rango')->assertViewHas('totales', ['Pollo' => 4, 'Salchipapa' => 2, 'Hamburguesa' => 0]);
        $this->get('/reportes/horas')->assertOk()->assertViewHas('horas', fn ($h) => array_sum($h) === 2)->assertSee('Hora de mayor demanda');
        $this->get('/reportes/horas?desde=2026-01-10&hasta=2026-01-01')->assertSessionHasErrors('hasta');
    }

    // ---------- Roles (RF-01.2, RNF-04) ----------

    public function test_cada_rol_solo_entra_a_sus_pantallas(): void
    {
        $this->como('caja1');
        $this->get('/cocina')->assertForbidden();
        $this->get('/caja')->assertForbidden();
        $this->get('/compras')->assertForbidden();
        $this->get('/reportes/platos')->assertForbidden();
        $this->get('/usuarios')->assertForbidden();
        $this->get('/pedidos/nuevo/platos')->assertOk();

        $this->como('cocina1');
        $this->get('/pedidos')->assertForbidden();
        $this->get('/cocina')->assertOk();

        $this->como('admin');
        foreach (['/pedidos', '/cocina', '/caja', '/compras', '/reportes/platos', '/reportes/horas', '/usuarios'] as $ruta) {
            $this->get($ruta)->assertOk();
        }
    }

    public function test_el_invitado_no_entra_a_ninguna_pantalla(): void
    {
        foreach (['/pedidos', '/pedidos/nuevo/platos', '/cocina', '/caja', '/compras', '/reportes/platos', '/usuarios'] as $ruta) {
            $this->get($ruta)->assertRedirect('/login');
        }
    }

    public function test_la_propietaria_asigna_roles_pero_no_se_quita_el_suyo(): void
    {
        $this->como('admin');
        $caja = Usuario::where('usuario', 'caja1')->first();
        $rolCocina = \App\Models\Rol::where('nombre', 'Cocina')->value('id');
        $rolCajera = \App\Models\Rol::where('nombre', 'Cajera')->value('id');

        $this->post("/usuarios/{$caja->id}/roles", ['roles' => [$rolCajera, $rolCocina]])->assertSessionHas('ok');
        $this->assertTrue($caja->fresh()->tieneRol('Cocina'));

        $this->post("/usuarios/{$caja->id}/roles", [])->assertSessionHasErrors('roles');

        $admin = Usuario::where('usuario', 'admin')->first();
        $this->post("/usuarios/{$admin->id}/roles", ['roles' => [$rolCajera]])->assertSessionHasErrors('roles');
        $this->assertTrue($admin->fresh()->tieneRol('Propietaria'));
    }
}
