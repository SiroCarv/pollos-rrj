<?php

namespace Tests\Feature;

use App\Models\ArqueoCaja;
use App\Models\Pedido;
use App\Models\Usuario;
use App\Models\ZonaDelivery;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * Caja y pago mixto: abrir (SCRUM-41), pago mixto (SCRUM-42), cierre comparando efectivo y QR (SCRUM-43)
 * y varias cajas el mismo día (SCRUM-47).
 * Ejecutar con:  php artisan test --filter=CajaTest
 */
class CajaTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /** Pedido de Bs 57 con moto de Bs 7 (Tundi): 2 hamburguesas y una salchipapa. */
    private function pedidoDe57(array $pago): array
    {
        return [
            'platos' => [
                ['producto_id' => $this->idProducto('Hamburguesa'), 'cantidad' => 2],
                ['producto_id' => $this->idProducto('Salchipapa'), 'cantidad' => 1],
            ],
            'tipo_pedido'  => 'telefono',
            'tipo_entrega' => 'delivery',
            'zona_id'      => ZonaDelivery::where('nombre', 'Tundi')->value('id'),
        ] + $pago;
    }

    // ---------- Abrir la caja (SCRUM-41) ----------

    public function test_sin_caja_abierta_no_se_registra_ninguna_venta(): void
    {
        $this->apiComo('caja1')->getJson('/api/menu')->assertOk()->assertJsonPath('caja_abierta', false);

        $this->postJson('/api/pedidos', $this->cuerpoMockup())->assertStatus(409)->assertJsonPath('codigo', 'caja_cerrada');
        $this->assertEquals(0, Pedido::count());
    }

    public function test_abrir_cuenta_billetes_y_monedas_y_calcula_el_saldo_inicial(): void
    {
        $this->travelTo(now()->setTime(17, 45));
        $this->apiComo('caja1');
        $this->getJson('/api/caja')->assertOk()->assertJsonPath('abierta', false)
            ->assertJsonPath('denominaciones', [20000, 10000, 5000, 2000, 1000, 500, 200, 100, 50, 20]);

        // 100 + 50 + 2x20 + 10 + 3x0,50 + 2x0,20 = 201,90
        $r = $this->postJson('/api/caja/abrir', ['conteo' => ['10000' => 1, '5000' => 1, '2000' => 2, '1000' => 1, '50' => 3, '20' => 2]])->assertCreated();

        $r->assertJsonPath('abierta', true)->assertJsonPath('saldo_inicial', 201.9)->assertJsonPath('abierta_por', 'Cajera de Prueba');
        $caja = ArqueoCaja::abierta();
        $this->assertEquals($r->json('numero'), $caja->id);
        $this->assertEquals(now()->toDateString(), $caja->fecha_trabajo->toDateString());
        $this->assertNotNull($caja->fecha_hora_apertura);
        $this->assertEquals(Usuario::where('usuario', 'caja1')->value('id'), $caja->usuario_id);
        $this->assertEquals(10, $caja->conteos()->where('momento', 'apertura')->count());
    }

    public function test_no_se_puede_abrir_una_segunda_caja(): void
    {
        $this->apiComo('caja1')->postJson('/api/caja/abrir', ['conteo' => [10000 => 1]])->assertCreated();
        $this->apiComo('admin')->postJson('/api/caja/abrir', ['conteo' => [10000 => 1]])
            ->assertStatus(422)->assertJsonPath('message', 'Ya hay una caja abierta. Ciérrela antes de abrir otra.');
        $this->assertEquals(1, ArqueoCaja::count());
    }

    public function test_el_conteo_rechaza_denominaciones_y_cantidades_invalidas(): void
    {
        $this->apiComo('caja1');
        $this->postJson('/api/caja/abrir', [])->assertStatus(422)->assertJsonValidationErrors('conteo');
        $this->postJson('/api/caja/abrir', ['conteo' => [300 => 1]])->assertStatus(422)->assertJsonValidationErrors('conteo');
        $this->postJson('/api/caja/abrir', ['conteo' => [10000 => -1]])->assertStatus(422)->assertJsonValidationErrors('conteo.10000');
        $this->postJson('/api/caja/abrir', ['conteo' => [10000 => 1.5]])->assertStatus(422)->assertJsonValidationErrors('conteo.10000');
        $this->assertEquals(0, ArqueoCaja::count());
    }

    public function test_se_puede_abrir_sin_dinero(): void
    {
        $this->apiComo('caja1')->postJson('/api/caja/abrir', ['conteo' => [20000 => 0]])->assertCreated()->assertJsonPath('saldo_inicial', 0);
    }

    public function test_antes_de_las_6_la_caja_y_sus_ventas_son_del_dia_anterior(): void
    {
        $this->travelTo(now()->setTime(1, 0));
        $this->abrirCaja();
        $pedido = $this->apiComo('caja1')->pedidoDelMockup();

        $this->assertEquals(now()->subDay()->toDateString(), ArqueoCaja::abierta()->fecha_trabajo->toDateString());
        $this->assertEquals(now()->subDay()->toDateString(), $pedido->fecha_trabajo->toDateString());
        $this->assertEquals(ArqueoCaja::abierta()->id, $pedido->arqueo_caja_id);
    }

    public function test_la_fecha_de_trabajo_se_mantiene_mientras_la_caja_sigue_abierta(): void
    {
        $this->travelTo(now()->setTime(22, 0));
        $this->abrirCaja();
        $this->travel(5)->hours();       // ya es el día siguiente
        $pedido = $this->apiComo('caja1')->pedidoDelMockup();

        $this->assertEquals(ArqueoCaja::abierta()->fecha_trabajo->toDateString(), $pedido->fecha_trabajo->toDateString());
        $this->assertNotEquals(now()->toDateString(), $pedido->fecha_trabajo->toDateString());
    }

    // ---------- Pago mixto (SCRUM-42) ----------

    public function test_pago_mixto_guarda_el_efectivo_y_el_saldo_por_qr(): void
    {
        $this->abrirCaja();
        $r = $this->apiComo('caja1')->postJson('/api/pedidos', $this->pedidoDe57(['metodo_pago' => 'mixto', 'monto_efectivo' => 20]))->assertCreated();

        $r->assertJsonPath('total', 57)->assertJsonPath('metodo_pago', 'mixto')->assertJsonPath('monto_efectivo', 20)
            ->assertJsonPath('monto_qr', 37)->assertJsonPath('cambio', null);
        $p = Pedido::first();
        $this->assertEquals([20, 37], [(float) $p->monto_efectivo, (float) $p->monto_qr]);
    }

    public function test_pago_mixto_rechaza_cero_o_un_monto_que_cubre_el_total(): void
    {
        $this->abrirCaja();
        $this->apiComo('caja1');
        foreach ([0, 57, 80, 20.35, 20.2] as $efectivo) {
            $this->postJson('/api/pedidos', $this->pedidoDe57(['metodo_pago' => 'mixto', 'monto_efectivo' => $efectivo]))
                ->assertStatus(422)->assertJsonValidationErrors('monto_efectivo');
        }
        $this->postJson('/api/pedidos', $this->pedidoDe57(['metodo_pago' => 'mixto']))->assertStatus(422)->assertJsonValidationErrors('monto_efectivo');
        $this->assertEquals(0, Pedido::count());
    }

    public function test_efectivo_y_qr_tambien_guardan_sus_montos(): void
    {
        $this->abrirCaja();
        $this->apiComo('caja1');
        $this->postJson('/api/pedidos', $this->pedidoDe57(['metodo_pago' => 'efectivo', 'billetes' => [10000 => 1]]))->assertCreated()
            ->assertJsonPath('monto_efectivo', 57)->assertJsonPath('monto_qr', 0)->assertJsonPath('cambio', 43);
        $this->postJson('/api/pedidos', $this->pedidoDe57(['metodo_pago' => 'qr']))->assertCreated()
            ->assertJsonPath('monto_efectivo', 0)->assertJsonPath('monto_qr', 57);
    }

    // ---------- Cierre comparando efectivo y QR (SCRUM-43) ----------

    public function test_el_pedido_mixto_del_ejemplo_cuenta_13_en_efectivo_y_37_en_qr(): void
    {
        $this->abrirCaja([10000 => 2]);                                       // 200
        $this->apiComo('caja1')->postJson('/api/pedidos', $this->pedidoDe57(['metodo_pago' => 'mixto', 'monto_efectivo' => 20]))->assertCreated();

        $r = $this->postJson('/api/caja/conteo', ['conteo' => [20000 => 1, 1000 => 1, 200 => 1, 100 => 1], 'qr_en_cuenta' => 37])->assertOk();

        $r->assertJsonPath('ingresos_efectivo', 13)->assertJsonPath('ingresos_qr', 37)->assertJsonPath('delivery_qr', 0)
            ->assertJsonPath('total_recaudado', 50)->assertJsonPath('saldo_neto', 250)->assertJsonPath('efectivo_esperado', 213)
            ->assertJsonPath('resultado_efectivo', 'cuadra')->assertJsonPath('resultado_qr', 'cuadra');
        $this->assertNotNull(ArqueoCaja::abierta(), 'Calcular el arqueo no cierra la caja.');
    }

    public function test_cierre_muestra_faltante_y_sobrante_por_separado_y_guarda_el_arqueo(): void
    {
        $this->abrirCaja([20000 => 1]);                                       // 200
        $this->apiComo('caja1');
        $this->pedidoDelMockup();                                             // 67 en efectivo (9 de moto)
        $this->pedidoDelMockup(['metodo_pago' => 'qr']);   // 67 por QR

        // Esperado en efectivo 200 + 58 = 258; se cuentan 250 (faltan 8). En la cuenta hay 70 de QR (sobran 3).
        $r = $this->apiComo('admin')->postJson('/api/caja/cerrar', ['conteo' => [20000 => 1, 5000 => 1], 'qr_en_cuenta' => 70, 'observaciones' => 'Faltan monedas'])->assertOk();

        $r->assertJsonPath('cerrada', true)->assertJsonPath('cerrada_por', 'José Sebastián Carvajal Aguilera')->assertJsonPath('observaciones', 'Faltan monedas')
            ->assertJsonPath('efectivo_esperado', 258)->assertJsonPath('efectivo_contado', 250)
            ->assertJsonPath('resultado_efectivo', 'faltante')->assertJsonPath('diferencia_efectivo', -8)
            ->assertJsonPath('resultado_qr', 'sobrante')->assertJsonPath('diferencia_qr', 3)
            ->assertJsonPath('ingresos_qr', 67)->assertJsonPath('delivery_qr', 9)->assertJsonPath('total_recaudado', 125);
        $this->assertNotNull($r->json('fecha_hora_cierre'));

        $caja = ArqueoCaja::find($r->json('numero'));
        $this->assertEquals('cerrada', $caja->estado);
        $this->assertNotNull($caja->fecha_hora_cierre);
        $this->assertEquals([-8, 3, 325], [(float) $caja->diferencia_efectivo, (float) $caja->diferencia_qr, (float) $caja->saldo_neto]);
        $this->assertEquals(10, $caja->conteos()->where('momento', 'cierre')->count());
        $this->assertNull(ArqueoCaja::abierta());
        $this->postJson('/api/pedidos', $this->cuerpoMockup())->assertStatus(409);
    }

    // ---------- Solo se cierra si cuadra (SCRUM-56) ----------

    public function test_la_cajera_no_puede_cerrar_una_caja_que_no_cuadra(): void
    {
        $this->abrirCaja([20000 => 1]);
        $this->apiComo('caja1');
        $this->pedidoDelMockup(['metodo_pago' => 'qr']);   // 67 por QR

        // Falta efectivo, sobra efectivo, falta QR y sobra QR: en ningún caso cierra, aunque escriba un motivo.
        foreach ([[[10000 => 1], 67], [[20000 => 1, 50 => 1], 67], [[20000 => 1], 66.5], [[20000 => 1], 70]] as [$conteo, $qr]) {
            $this->postJson('/api/caja/conteo', ['conteo' => $conteo, 'qr_en_cuenta' => $qr])->assertOk()
                ->assertJsonPath('cuadra', false)->assertJsonPath('puede_cerrar_sin_cuadrar', false);
            $this->postJson('/api/caja/cerrar', ['conteo' => $conteo, 'qr_en_cuenta' => $qr, 'observaciones' => 'x'])
                ->assertStatus(422)->assertJsonValidationErrors('conteo');
        }
        $this->assertNotNull(ArqueoCaja::abierta());

        $this->postJson('/api/caja/cerrar', ['conteo' => [20000 => 1], 'qr_en_cuenta' => 67])->assertOk()
            ->assertJsonPath('cuadra', true)->assertJsonPath('cerrada', true);
    }

    public function test_la_propietaria_cierra_sin_cuadrar_solo_si_escribe_el_motivo(): void
    {
        $this->abrirCaja([20000 => 1]);
        $this->apiComo('admin');
        $datos = ['conteo' => [10000 => 1], 'qr_en_cuenta' => 0];

        $this->postJson('/api/caja/conteo', $datos)->assertOk()->assertJsonPath('puede_cerrar_sin_cuadrar', true);
        $this->postJson('/api/caja/cerrar', $datos)->assertStatus(422)->assertJsonValidationErrors('observaciones');
        $this->postJson('/api/caja/cerrar', $datos + ['observaciones' => '   '])->assertStatus(422);
        $this->assertNotNull(ArqueoCaja::abierta());

        $id = $this->postJson('/api/caja/cerrar', $datos + ['observaciones' => 'Billete falso retirado'])->assertOk()->json('numero');

        $this->assertEquals('Billete falso retirado', ArqueoCaja::find($id)->observaciones);
        $this->get("/api/caja/{$id}/arqueo")->assertOk()->assertSee('Motivo del cierre sin cuadrar')->assertSee('Billete falso retirado');
    }

    public function test_el_cierre_pide_el_total_qr_y_una_caja_abierta(): void
    {
        $this->apiComo('caja1');
        $this->postJson('/api/caja/conteo', ['conteo' => [10000 => 1], 'qr_en_cuenta' => 0])->assertStatus(409);

        $this->abrirCaja();
        $this->postJson('/api/caja/cerrar', ['conteo' => [10000 => 1]])->assertStatus(422)->assertJsonValidationErrors('qr_en_cuenta');
        $this->assertNotNull(ArqueoCaja::abierta());
    }

    public function test_el_arqueo_cerrado_se_puede_imprimir(): void
    {
        $this->abrirCaja();
        $this->apiComo('caja1')->pedidoDelMockup();
        $id = $this->apiComo('admin')->postJson('/api/caja/cerrar', ['conteo' => [20000 => 1, 5000 => 1], 'qr_en_cuenta' => 0, 'observaciones' => 'Prueba'])->assertOk()->json('numero');

        $this->apiComo('caja1')->get("/api/caja/{$id}/arqueo")->assertOk()
            ->assertSee('Arqueo de la caja N° ' . $id)->assertSee('Cajera de Prueba')->assertSee('Total recaudado')
            ->assertSee('Cuadre de efectivo')->assertSee('Faltante Bs 8')->assertSee('Bs 0,50');
    }

    public function test_cocina_no_usa_la_caja(): void
    {
        $this->apiComo('cocina1');
        $this->getJson('/api/caja')->assertForbidden();
        $this->postJson('/api/caja/abrir', ['conteo' => [10000 => 1]])->assertForbidden();
    }

    // ---------- Varias cajas el mismo día (SCRUM-47) ----------

    public function test_despues_de_cerrar_se_abre_otra_el_mismo_dia_y_cada_una_suma_solo_lo_suyo(): void
    {
        $this->travelTo(now()->setTime(19, 0));
        $this->abrirCaja([10000 => 1]);                                       // primera: 100
        $this->apiComo('caja1')->pedidoDelMockup();                           // 58 en efectivo
        $primera = $this->postJson('/api/caja/cerrar', ['conteo' => [10000 => 1, 5000 => 1, 500 => 1, 200 => 1, 100 => 1], 'qr_en_cuenta' => 0])
            ->assertOk()->assertJsonPath('resultado_efectivo', 'cuadra')->json();

        $this->postJson('/api/caja/abrir', ['conteo' => [5000 => 1]])->assertCreated()->assertJsonPath('saldo_inicial', 50);
        $this->postJson('/api/pedidos', $this->pedidoDe57(['metodo_pago' => 'efectivo', 'billetes' => [5000 => 1, 1000 => 1]]))->assertCreated();
        $segunda = $this->postJson('/api/caja/cerrar', ['conteo' => [10000 => 1], 'qr_en_cuenta' => 0])->assertOk()->json();

        $this->assertNotEquals($primera['numero'], $segunda['numero']);
        $this->assertEquals($primera['fecha_trabajo'], $segunda['fecha_trabajo']);
        $this->assertEquals(50, $segunda['ingresos_efectivo']);              // solo la venta de Bs 57 (sin moto)
        $this->assertEquals(100, $segunda['efectivo_esperado']);
        $this->assertEquals('cuadra', $segunda['resultado_efectivo']);
        $this->assertEquals(2, ArqueoCaja::where('estado', 'cerrada')->count());
    }

    public function test_la_propietaria_cierra_la_caja_de_otra_persona_y_queda_registrado(): void
    {
        $this->apiComo('caja1')->postJson('/api/caja/abrir', ['conteo' => [10000 => 1]])->assertCreated();

        $r = $this->apiComo('admin')->postJson('/api/caja/cerrar', ['conteo' => [10000 => 1], 'qr_en_cuenta' => 0])->assertOk();

        $r->assertJsonPath('abierta_por', 'Cajera de Prueba')->assertJsonPath('cerrada_por', 'José Sebastián Carvajal Aguilera');
        $this->assertEquals(Usuario::where('usuario', 'admin')->value('id'), ArqueoCaja::first()->usuario_cierre_id);
    }

    public function test_no_se_cierra_otra_caja_distinta_de_la_contada(): void
    {
        $caja = $this->abrirCaja();
        $this->apiComo('caja1')->postJson('/api/caja/cerrar', ['numero' => $caja->id + 1, 'conteo' => [20000 => 1], 'qr_en_cuenta' => 0])->assertStatus(422);
        $this->assertNotNull(ArqueoCaja::abierta());
    }

    // ---------- Panel web (W19) ----------

    public function test_la_cajera_abre_la_caja_desde_la_web(): void
    {
        $this->actingAs(Usuario::where('usuario', 'caja1')->first());
        $this->get('/panel')->assertOk()->assertSee('Caja');
        $this->get('/caja')->assertOk()->assertSee('Caja · abrir')->assertSee('Caja cerrada')->assertSee('Bs 0,20')->assertSee('Abrir caja');

        $this->post('/caja/abrir', ['conteo' => [10000 => '1', 5000 => '1', 20 => '']])->assertRedirect('/caja')->assertSessionHas('ok');
        $this->assertEquals(150, ArqueoCaja::abierta()->caja_inicial);
        $this->get('/caja')->assertSee('Caja N° ' . ArqueoCaja::abierta()->id . ' abierta')->assertSee('desde la app');

        $this->post('/caja/abrir', ['conteo' => [10000 => '1']])->assertSessionHasErrors('conteo');
        $this->assertEquals(1, ArqueoCaja::count());
    }

    public function test_cocina_no_abre_la_caja_por_la_web(): void
    {
        $this->actingAs(Usuario::where('usuario', 'cocina1')->first());
        $this->get('/caja')->assertForbidden();
        $this->post('/caja/abrir', ['conteo' => [10000 => '1']])->assertForbidden();
        $this->assertEquals(0, ArqueoCaja::count());
    }
}
