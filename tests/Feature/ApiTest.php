<?php

namespace Tests\Feature;

use App\Models\BilleteRecibido;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\TokenAcceso;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * API JSON que consume la app Kotlin: login con token, menú, pedido y cobro, y cocina.
 * Ejecutar con:  php artisan test --filter=ApiTest
 */
class ApiTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->abrirCaja();     // las pruebas de caja están en CajaTest
    }

    // ---------- Login con token ----------

    public function test_login_devuelve_token_usuario_y_roles(): void
    {
        $r = $this->postJson('/api/login', ['usuario' => 'caja1', 'password' => self::CLAVE])->assertOk();

        $r->assertJsonPath('usuario.usuario', 'caja1')->assertJsonPath('usuario.roles', ['Cajera']);
        $this->assertMatchesRegularExpression('/^\d+\|.{48}$/', $r->json('token'));
        // En la base solo queda el hash, nunca el token en claro.
        $this->assertDatabaseMissing('token_acceso', ['token_hash' => explode('|', $r->json('token'))[1]]);
        $this->assertEquals(1, TokenAcceso::count());
    }

    public function test_login_con_clave_mala_da_mensaje_generico_y_se_bloquea(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['usuario' => 'caja1', 'password' => 'mala' . $i])
                ->assertStatus(401)->assertJsonPath('message', 'Usuario o contraseña incorrectos.');
        }
        $this->postJson('/api/login', ['usuario' => 'caja1', 'password' => self::CLAVE])->assertStatus(429);
    }

    public function test_usuario_desactivado_no_entra(): void
    {
        Usuario::where('usuario', 'caja1')->update(['activo' => false]);
        $this->postJson('/api/login', ['usuario' => 'caja1', 'password' => self::CLAVE])->assertStatus(403);
    }

    public function test_sin_token_o_con_token_falso_responde_401(): void
    {
        $this->getJson('/api/menu')->assertStatus(401);
        $this->withToken('1|falso')->getJson('/api/menu')->assertStatus(401);
        $this->withToken('basura')->getJson('/api/yo')->assertStatus(401);
    }

    public function test_el_token_vencido_o_cerrado_deja_de_servir(): void
    {
        $this->apiComo('caja1')->getJson('/api/yo')->assertOk()->assertJsonPath('usuario', 'caja1');

        TokenAcceso::query()->update(['expira_en' => now()->subMinute()]);
        $this->getJson('/api/yo')->assertStatus(401);
    }

    public function test_logout_invalida_el_token(): void
    {
        $this->apiComo('caja1')->postJson('/api/logout')->assertOk();
        $this->assertEquals(0, TokenAcceso::count());
        $this->getJson('/api/yo')->assertStatus(401);
    }

    // ---------- Crear usuario con aprobación (SCRUM-38) ----------

    private function datosRegistro(array $cambios = []): array
    {
        return array_merge(['nombre_completo' => 'María Rojas', 'usuario' => 'mrojas', 'email' => 'mrojas@example.com', 'password' => 'Clave2026*', 'password_confirmation' => 'Clave2026*', 'rol' => 'Cajera'], $cambios);
    }

    public function test_registro_crea_una_cuenta_pendiente_sin_token_ni_roles(): void
    {
        $this->postJson('/api/registro', $this->datosRegistro())->assertCreated()->assertJsonStructure(['message'])->assertJsonMissingPath('token');

        $u = Usuario::where('usuario', 'mrojas')->firstOrFail();
        $this->assertEquals('pendiente', $u->estado);
        $this->assertEquals('mrojas@example.com', $u->email);
        $this->assertFalse($u->activo);
        $this->assertEquals(0, $u->roles()->count());
        $this->assertEquals('Cajera', $u->rolSolicitado->nombre);
        $this->assertEquals(0, TokenAcceso::count());
    }

    public function test_cuenta_pendiente_o_rechazada_no_inicia_sesion_en_la_app(): void
    {
        $this->postJson('/api/registro', $this->datosRegistro())->assertCreated();

        $this->postJson('/api/login', ['usuario' => 'mrojas', 'password' => 'Clave2026*'])
            ->assertStatus(403)->assertJsonPath('message', 'Su cuenta está pendiente de aprobación. La propietaria debe aprobarla antes de que pueda ingresar.');
        $this->postJson('/api/login', ['usuario' => 'mrojas', 'password' => 'mala'])->assertStatus(401);   // clave mala: mensaje genérico

        Usuario::where('usuario', 'mrojas')->update(['estado' => 'rechazado']);
        $this->postJson('/api/login', ['usuario' => 'mrojas', 'password' => 'Clave2026*'])->assertStatus(403)->assertJsonPath('message', 'Su solicitud de acceso fue rechazada. Comuníquese con la propietaria.');
        $this->assertEquals(0, TokenAcceso::count());
    }

    public function test_la_cuenta_aprobada_inicia_sesion_con_el_rol_pedido(): void
    {
        $this->postJson('/api/registro', $this->datosRegistro(['rol' => 'Cocina']))->assertCreated();

        $this->actingAs(Usuario::where('usuario', 'admin')->first())->post('/usuarios/' . Usuario::where('usuario', 'mrojas')->value('id') . '/aprobar');

        $this->postJson('/api/login', ['usuario' => 'mrojas', 'password' => 'Clave2026*'])->assertOk()->assertJsonPath('usuario.roles', ['Cocina']);
    }

    public function test_registro_valida_los_datos(): void
    {
        $this->postJson('/api/registro', $this->datosRegistro(['usuario' => 'caja1']))->assertStatus(422)->assertJsonValidationErrors('usuario');
        $this->postJson('/api/registro', $this->datosRegistro(['password_confirmation' => 'distinta']))->assertStatus(422)->assertJsonValidationErrors('password');
        $this->postJson('/api/registro', $this->datosRegistro(['password' => '1234567', 'password_confirmation' => '1234567']))->assertStatus(422)->assertJsonValidationErrors('password');
        $this->postJson('/api/registro', $this->datosRegistro(['rol' => 'Propietaria']))->assertStatus(422)->assertJsonValidationErrors('rol');
        $this->postJson('/api/registro', $this->datosRegistro(['rol' => null]))->assertStatus(422)->assertJsonValidationErrors('rol');
        $this->postJson('/api/registro', $this->datosRegistro(['email' => null]))->assertStatus(422)->assertJsonValidationErrors('email');
        $this->postJson('/api/registro', $this->datosRegistro(['email' => 'sin-arroba']))->assertStatus(422)->assertJsonValidationErrors('email');
        $this->assertEquals(3, Usuario::count());
    }

    // ---------- Menú ----------

    public function test_el_menu_trae_platos_extras_barrios_y_billetes(): void
    {
        $r = $this->apiComo('caja1')->getJson('/api/menu')->assertOk();

        $this->assertCount(6, $r->json('platos'));       // 4 pollos + hamburguesa + salchipapa
        $this->assertCount(3, $r->json('extras'));       // papa, arroz, salsa (la pura papa va aparte)
        $this->assertCount(6, $r->json('zonas'));
        $this->assertEquals(1, $r->json('recargo_pura_papa'));
        $this->assertEquals(1, $r->json('recargo_puro_arroz'));
        $this->assertEquals([20000, 10000, 5000, 2000, 1000, 500, 200, 100, 50, 20], $r->json('denominaciones'));
        $this->assertEquals('contra', collect($r->json('platos'))->firstWhere('nombre', 'Pollo económico contra')['imagen']);
        $this->assertEquals(['papas', 'arroz', 'salsa'], array_column($r->json('extras'), 'imagen'));
        $this->assertEquals(['Jorori', 'Tundi', 'Viana', 'Villa Arturo', 'Villa Sol 1', 'Villa Sol 2'], array_column($r->json('zonas'), 'nombre'));
        $this->assertEquals(18, collect($r->json('platos'))->firstWhere('nombre', 'Pollo económico pierna')['precio']);
    }

    // ---------- Pedido: cálculo y cobro ----------

    public function test_calcular_no_guarda_y_devuelve_el_total_del_mockup(): void
    {
        $cuerpo = $this->cuerpoMockup();
        unset($cuerpo['metodo_pago'], $cuerpo['billetes'], $cuerpo['tipo_pedido']);

        $r = $this->apiComo('caja1')->postJson('/api/pedidos/calcular', $cuerpo)->assertOk();

        $this->assertEquals(58, $r->json('subtotal'));        // 18+1 + 20 + 16 + 3
        $this->assertEquals(8, $r->json('tarifa'));
        $this->assertEquals(1, $r->json('recargo_lluvia'));
        $this->assertEquals(67, $r->json('total'));
        $this->assertEquals('Viana', $r->json('zona'));
        $this->assertCount(4, $r->json('lineas'));
        $this->assertEquals(0, Pedido::count());
    }

    public function test_guardar_cobra_en_efectivo_y_calcula_el_cambio(): void
    {
        $r = $this->apiComo('caja1')->postJson('/api/pedidos', $this->cuerpoMockup())->assertCreated();

        $this->assertEquals(67, $r->json('total'));
        $this->assertEquals(33, $r->json('cambio'));
        $this->assertEquals('pendiente', $r->json('estado'));
        $this->assertTrue($r->json('hay_lluvia'));
        $this->assertCount(4, $r->json('detalles'));
        $this->assertTrue(collect($r->json('detalles'))->contains(fn ($d) => $d['pura_papa'] && $d['precio_unitario'] == 19));
    }

    public function test_el_cliente_no_puede_imponer_precios(): void
    {
        $cuerpo = $this->cuerpoMockup(['total' => 1, 'subtotal' => 1]);
        $cuerpo['platos'][0]['precio'] = 1;

        $this->apiComo('caja1');
        $this->assertEquals(67, $this->pedidoDelMockup()->total);
        $r = $this->postJson('/api/pedidos', $cuerpo)->assertCreated();
        $this->assertEquals(67, $r->json('total'));
    }

    public function test_la_pura_papa_solo_se_aplica_al_pollo_economico(): void
    {
        $s = $this->idProducto('Salchipapa');
        $this->apiComo('caja1')->postJson('/api/pedidos', [
            'platos' => [['producto_id' => $s, 'cantidad' => 2, 'pura_papa' => 2]],
            'tipo_pedido' => 'presencial', 'tipo_entrega' => 'llevar', 'metodo_pago' => 'qr',
        ])->assertCreated()->assertJsonPath('total', 32);
    }

    public function test_varias_presas_iguales_se_reparten_entre_pura_papa_y_puro_arroz(): void
    {
        $contra = $this->idProducto('Pollo económico contra');
        $r = $this->apiComo('caja1')->postJson('/api/pedidos', [
            'platos' => [['producto_id' => $contra, 'cantidad' => 4, 'pura_papa' => 2, 'puro_arroz' => 1]],
            'tipo_pedido' => 'presencial', 'tipo_entrega' => 'llevar', 'metodo_pago' => 'qr',
        ])->assertCreated()->assertJsonPath('total', 75);          // 4 x 18 + 3 platos con recargo de Bs 1

        $lineas = collect($r->json('detalles'));
        $this->assertEquals(['Contra', 'Contra (pura papa)', 'Contra (puro arroz)'], $lineas->pluck('nombre')->all());
        $this->assertEquals([1, 2, 1], $lineas->pluck('cantidad')->all());
        $this->assertEquals([18, 19, 19], $lineas->pluck('precio_unitario')->all());
        $this->assertEquals(1, DetallePedido::where('puro_arroz', true)->count());

        $this->apiComo('cocina1')->getJson('/api/cocina')->assertOk()->assertJsonPath('pedidos.0.detalles.2.nombre', 'Contra (puro arroz)');
    }

    public function test_cualquier_presa_puede_ser_puro_arroz_pero_no_mas_de_las_pedidas(): void
    {
        $this->apiComo('caja1');
        foreach (['pierna' => 19, 'ala' => 19, 'contra' => 19, 'pecho' => 21] as $presa => $precio) {
            // Pide 1 con las dos marcas: manda la pura papa y no se cobra dos veces el recargo.
            $r = $this->postJson('/api/pedidos/calcular', [
                'platos' => [['producto_id' => $this->idProducto("Pollo económico $presa"), 'cantidad' => 1, 'puro_arroz' => 1]], 'tipo_entrega' => 'mesa',
            ])->assertOk();
            $this->assertEquals($precio, $r->json('total'), $presa);
            $this->assertTrue($r->json('lineas.0.puro_arroz'));
        }

        $r = $this->postJson('/api/pedidos/calcular', [
            'platos' => [['producto_id' => $this->idProducto('Pollo económico ala'), 'cantidad' => 2, 'pura_papa' => 2, 'puro_arroz' => 2]], 'tipo_entrega' => 'mesa',
        ])->assertOk()->assertJsonPath('total', 38);
        $this->assertCount(1, $r->json('lineas'));

        // La hamburguesa no tiene esa opción.
        $this->postJson('/api/pedidos/calcular', [
            'platos' => [['producto_id' => $this->idProducto('Hamburguesa'), 'cantidad' => 1, 'puro_arroz' => 1]], 'tipo_entrega' => 'mesa',
        ])->assertOk()->assertJsonPath('total', 17);
    }

    public function test_los_recargos_no_se_venden_sueltos(): void
    {
        $this->apiComo('caja1');
        foreach (['Pura papa (recargo)', 'Puro arroz (recargo)'] as $nombre) {
            $this->postJson('/api/pedidos', $this->cuerpoMockup(['extras' => [['producto_id' => $this->idProducto($nombre), 'cantidad' => 1]]]))
                ->assertStatus(422)->assertJsonValidationErrors('extras.0.producto_id');
        }
    }

    public function test_pedido_sin_platos_se_rechaza(): void
    {
        $this->apiComo('caja1')->postJson('/api/pedidos', $this->cuerpoMockup(['platos' => []]))
            ->assertStatus(422)->assertJsonValidationErrors('platos');
        $this->assertEquals(0, Pedido::count());
    }

    public function test_delivery_sin_barrio_no_continua(): void
    {
        $this->apiComo('caja1')->postJson('/api/pedidos/calcular', ['platos' => [['producto_id' => $this->idProducto('Hamburguesa'), 'cantidad' => 1]], 'tipo_entrega' => 'delivery'])
            ->assertStatus(422)->assertJsonValidationErrors('zona_id');
    }

    public function test_un_extra_no_puede_entrar_como_plato_ni_al_reves(): void
    {
        $this->apiComo('caja1')->postJson('/api/pedidos', $this->cuerpoMockup(['platos' => [['producto_id' => $this->idProducto('Salsa extra'), 'cantidad' => 1]]]))
            ->assertStatus(422)->assertJsonValidationErrors('platos.0.producto_id');
        $this->postJson('/api/pedidos', $this->cuerpoMockup(['extras' => [['producto_id' => $this->idProducto('Hamburguesa'), 'cantidad' => 1]]]))
            ->assertStatus(422)->assertJsonValidationErrors('extras.0.producto_id');
    }

    // ---------- SCRUM-48: varios billetes y monedas ----------

    public function test_se_cobra_con_varios_billetes_y_monedas_y_quedan_registrados(): void
    {
        // Total 67: paga con 2 de Bs 20, 2 de Bs 10, 1 de Bs 5 y 4 de Bs 0,50 = Bs 67.
        $r = $this->apiComo('caja1')->postJson('/api/pedidos', $this->cuerpoMockup(['billetes' => [2000 => 2, 1000 => 2, 500 => 1, 50 => 4, 20000 => 0]]))
            ->assertCreated()->assertJsonPath('monto_recibido', 67)->assertJsonPath('cambio', 0);

        $esperado = [['denominacion' => 2000, 'cantidad' => 2], ['denominacion' => 1000, 'cantidad' => 2], ['denominacion' => 500, 'cantidad' => 1], ['denominacion' => 50, 'cantidad' => 4]];
        $this->assertEquals($esperado, $r->json('billetes'));
        $this->assertEquals(4, BilleteRecibido::where('pedido_id', $r->json('id'))->count());
        $this->getJson('/api/pedidos/' . $r->json('id'))->assertOk()->assertJsonPath('billetes', $esperado);
    }

    public function test_el_cambio_sale_de_lo_que_suman_los_billetes(): void
    {
        $this->apiComo('caja1')->postJson('/api/pedidos', $this->cuerpoMockup(['billetes' => ['5000' => 1, '2000' => 1], 'monto_recibido' => 5]))
            ->assertCreated()->assertJsonPath('monto_recibido', 70)->assertJsonPath('cambio', 3);       // 50 + 20 - 67
    }

    public function test_si_lo_recibido_no_alcanza_dice_cuanto_falta_y_no_registra(): void
    {
        $this->apiComo('caja1')->postJson('/api/pedidos', $this->cuerpoMockup(['billetes' => [5000 => 1, 1000 => 1]]))
            ->assertStatus(422)->assertJsonValidationErrors(['billetes' => 'faltan Bs 7']);
        $this->postJson('/api/pedidos', $this->cuerpoMockup(['billetes' => null]))->assertStatus(422)->assertJsonValidationErrors('billetes');
        $this->postJson('/api/pedidos', $this->cuerpoMockup(['billetes' => [5000 => 0]]))->assertStatus(422)->assertJsonValidationErrors('billetes');
        $this->postJson('/api/pedidos', $this->cuerpoMockup(['billetes' => [3000 => 3]]))->assertStatus(422)->assertJsonValidationErrors('billetes');
        $this->postJson('/api/pedidos', $this->cuerpoMockup(['billetes' => [10000 => -1]]))->assertStatus(422);
        $this->assertEquals(0, Pedido::count());
        $this->assertEquals(0, BilleteRecibido::count());
    }

    public function test_cobro_por_qr_no_lleva_cambio(): void
    {
        $r = $this->apiComo('caja1')->postJson('/api/pedidos', $this->cuerpoMockup(['metodo_pago' => 'qr']))->assertCreated();
        $this->assertEquals('qr', $r->json('metodo_pago'));
        $this->assertNull($r->json('cambio'));
        $this->assertSame([], $r->json('billetes'));
        $this->assertEquals(0, BilleteRecibido::count());
        $this->assertTrue($r->json('pagado'));
    }

    // ---------- Pedidos del día, cocina, entrega ----------

    public function test_cocina_ve_la_cola_por_hora_y_cambia_el_estado(): void
    {
        $this->apiComo('caja1');
        $primero = $this->pedidoDelMockup();
        $primero->update(['fecha_hora_pedido' => now()->subMinutes(20)]);
        $segundo = $this->pedidoDelMockup();

        $this->apiComo('cocina1');
        $cola = $this->getJson('/api/cocina')->assertOk()->json('pedidos');
        $this->assertEquals([$primero->id, $segundo->id], array_column($cola, 'id'));
        $this->assertEquals(20, $cola[0]['minutos_espera']);

        $this->postJson("/api/cocina/{$primero->id}/listo")->assertStatus(422);        // no se salta la preparación
        $this->postJson("/api/cocina/{$primero->id}/iniciar")->assertOk()->assertJsonPath('estado', 'en_preparacion');
        $this->postJson("/api/cocina/{$primero->id}/iniciar")->assertStatus(422);
        $this->postJson("/api/cocina/{$primero->id}/listo")->assertOk()->assertJsonPath('estado', 'listo');
        $this->assertEquals([$segundo->id], array_column($this->getJson('/api/cocina')->json('pedidos'), 'id'));
    }

    public function test_la_cajera_solo_entrega_lo_que_cocina_marco_listo(): void
    {
        $pedido = $this->apiComo('caja1')->pedidoDelMockup();

        $this->postJson("/api/pedidos/{$pedido->id}/entregar")->assertStatus(422);
        $pedido->update(['estado' => 'listo']);
        $this->postJson("/api/pedidos/{$pedido->id}/entregar")->assertOk()->assertJsonPath('estado', 'entregado');
    }

    public function test_pedidos_del_dia_con_filtro_y_detalle(): void
    {
        $this->apiComo('caja1');
        $a = $this->pedidoDelMockup();
        $b = $this->pedidoDelMockup();
        $b->update(['estado' => 'listo']);

        $r = $this->getJson('/api/pedidos')->assertOk();
        $this->assertEquals([$b->id, $a->id], array_column($r->json('pedidos'), 'id'));
        $this->assertEquals([$b->id], array_column($this->getJson('/api/pedidos?estado=listo')->json('pedidos'), 'id'));

        $this->getJson("/api/pedidos/{$a->id}")->assertOk()->assertJsonPath('zona', 'Viana')->assertJsonCount(4, 'detalles');
        $this->getJson('/api/pedidos/9999')->assertStatus(404);
    }

    // ---------- Roles (RF-01.2, RNF-04) ----------

    public function test_cada_rol_solo_usa_sus_funciones(): void
    {
        $this->apiComo('caja1');
        $this->getJson('/api/cocina')->assertForbidden()->assertJsonPath('message', 'Su usuario no tiene permiso para esta función.');
        $this->getJson('/api/caja')->assertOk();                // desde el Sprint 4 la cajera abre y cierra la caja
        $this->getJson('/api/menu')->assertOk()->assertJsonPath('caja_abierta', true);

        $this->apiComo('cocina1');
        $this->getJson('/api/menu')->assertForbidden();
        $this->postJson('/api/pedidos', $this->cuerpoMockup())->assertForbidden();
        $this->getJson('/api/cocina')->assertOk();
        $this->getJson('/api/caja')->assertForbidden();
        $this->postJson('/api/caja/abrir', ['conteo' => [1000 => 1]])->assertForbidden();

        $this->apiComo('admin');
        foreach (['/api/menu', '/api/pedidos', '/api/cocina', '/api/caja'] as $ruta) {
            $this->getJson($ruta)->assertOk();
        }
    }

    public function test_cocina_puede_ver_el_detalle_pero_no_entregar(): void
    {
        $pedido = $this->apiComo('caja1')->pedidoDelMockup();
        $pedido->update(['estado' => 'listo']);

        $this->apiComo('cocina1');
        $this->getJson("/api/pedidos/{$pedido->id}")->assertOk();
        $this->postJson("/api/pedidos/{$pedido->id}/entregar")->assertForbidden();
    }
}
