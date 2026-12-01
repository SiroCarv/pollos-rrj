<?php

namespace Tests\Feature;

use App\Models\ArqueoCaja;
use App\Models\CategoriaProducto;
use App\Models\CompraProveedor;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\ZonaDelivery;
use App\Services\Caja;
use App\Services\Reportes;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * Historias del Sprint 5: anular pedidos (36 y 46), arroz agotado (34), menú y tarifas (35 y 55), resumen del día (27),
 * reporte semanal (45), historial de cajas (44), crear usuarios (54) y crear roles (49).
 * Ejecutar con:  php artisan test --filter=Sprint5Test
 */
class Sprint5Test extends TestCase
{
    use ConPedidos, RefreshDatabase;

    private ArqueoCaja $caja;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-05 20:00:00');     // jueves
        $this->seed(DatabaseSeeder::class);
        $this->caja = $this->abrirCaja();              // Bs 200
    }

    private function usuario(string $login): Usuario
    {
        return Usuario::where('usuario', $login)->firstOrFail();
    }

    private function comoWeb(string $login): static
    {
        return $this->actingAs($this->usuario($login));
    }

    /** Sesión nueva por la API: las llamadas anteriores pueden haber dejado otro usuario. */
    private function api(string $login): static
    {
        $this->app['auth']->forgetGuards();

        return $this->apiComo($login);
    }

    public function test_los_datos_de_demostracion_se_cargan(): void
    {
        $this->caja->delete();
        $this->seed(\Database\Seeders\DemoSeeder::class);

        $this->assertSame(0, ArqueoCaja::where('estado', ArqueoCaja::ABIERTA)->count());
        $this->assertSame(1, ArqueoCaja::where('diferencia_efectivo', '<', 0)->whereNotNull('observaciones')->count());
        $this->comoWeb('admin')->get('/cajas')->assertOk();
        $this->get('/resumen')->assertOk();
        $this->get('/reportes/semanal')->assertOk();
    }

    // ---------- Anular pedidos (SCRUM-36 y 46) ----------

    public function test_anular_un_pedido_pendiente_deja_de_sumar_en_la_caja(): void
    {
        $this->api('caja1');
        $pedido = $this->pedidoDelMockup();                                   // Bs 67 en efectivo, moto Bs 9
        $this->pedidoDelMockup(['metodo_pago' => 'qr', 'billetes' => null]);  // Bs 67 por QR
        $this->assertEquals(58, app(Caja::class)->movimientos($this->caja)['ingresos_efectivo']);

        $this->postJson("/api/pedidos/{$pedido->id}/anular")->assertOk()
            ->assertJsonPath('estado', 'anulado')->assertJsonPath('estado_texto', 'Anulado')
            // Con esto la app dice cuánto devolver y por qué medio.
            ->assertJsonPath('metodo_pago', 'efectivo')->assertJsonPath('total', 67);

        $m = app(Caja::class)->movimientos($this->caja);
        $this->assertEquals(0, $m['ingresos_efectivo']);
        $this->assertEquals(67, $m['ingresos_qr']);
        $this->assertEquals(200, $m['efectivo_esperado']);

        // No va a cocina ni cuenta en los reportes.
        $this->assertCount(1, $this->api('cocina1')->getJson('/api/cocina')->json('pedidos'));
        $hoy = Carbon::parse('2026-11-05');
        $this->assertSame(3, array_sum(app(Reportes::class)->platosPorDia($hoy, $hoy)->first()));
        $this->assertEquals(1, app(Reportes::class)->pedidosPorHora($hoy, $hoy)->sum());
        $this->assertEquals(67, Reportes::sumar(app(Reportes::class)->totalesPorFecha($hoy, $hoy))['ventas']);
        // Sigue en la lista de pedidos del día, filtrable por estado.
        $this->assertCount(1, $this->api('caja1')->getJson('/api/pedidos?estado=anulado')->json('pedidos'));
    }

    public function test_no_se_anula_un_pedido_en_preparacion_ni_ya_preparado(): void
    {
        $this->api('caja1');
        $pedido = $this->pedidoDelMockup();
        $this->api('cocina1')->postJson("/api/cocina/{$pedido->id}/iniciar")->assertOk();

        $this->api('caja1')->postJson("/api/pedidos/{$pedido->id}/anular")->assertStatus(422)
            ->assertJsonPath('message', "El pedido N° {$pedido->id} ya está en preparación: desde este momento no se anula ni hay devolución.");
        $this->assertSame('en_preparacion', $pedido->fresh()->estado);
        $this->assertEquals(58, app(Caja::class)->movimientos($this->caja)['ingresos_efectivo']);

        $this->api('cocina1')->postJson("/api/cocina/{$pedido->id}/listo")->assertOk();
        $this->api('caja1')->postJson("/api/pedidos/{$pedido->id}/anular")->assertStatus(422);
        $this->assertSame('listo', $pedido->fresh()->estado);
    }

    public function test_un_pedido_anulado_no_se_prepara_ni_se_anula_dos_veces(): void
    {
        $this->api('caja1');
        $pedido = $this->pedidoDelMockup();
        $this->postJson("/api/pedidos/{$pedido->id}/anular")->assertOk();
        $this->postJson("/api/pedidos/{$pedido->id}/anular")->assertStatus(422);
        $this->postJson("/api/pedidos/{$pedido->id}/entregar")->assertStatus(422);

        $this->api('cocina1')->postJson("/api/cocina/{$pedido->id}/iniciar")->assertStatus(422)
            ->assertJsonPath('message', 'El pedido fue anulado en caja: no se prepara.');
        // Cocina no puede anular.
        $this->postJson("/api/pedidos/{$pedido->id}/anular")->assertForbidden();
    }

    public function test_no_se_anula_un_pedido_de_una_caja_ya_cerrada(): void
    {
        $this->api('caja1');
        $pedido = $this->pedidoDelMockup();
        $this->postJson('/api/caja/cerrar', ['conteo' => [20000 => 1, 5000 => 1, 500 => 1, 200 => 1, 100 => 1], 'qr_en_cuenta' => 0])->assertOk();

        $this->postJson("/api/pedidos/{$pedido->id}/anular")->assertStatus(422);
        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }

    // ---------- Arroz agotado (SCRUM-34) ----------

    public function test_con_el_arroz_agotado_los_pedidos_nuevos_esperan_30_minutos(): void
    {
        $this->api('caja1');
        $antes = $this->pedidoDelMockup();
        $this->assertNull($antes->tiempo_espera_min);

        $this->api('cocina1')->postJson('/api/cocina/arroz', ['agotado' => true])->assertOk()
            ->assertJson(['arroz_agotado' => true, 'espera_min' => 30]);
        $this->getJson('/api/cocina')->assertJson(['arroz_agotado' => true, 'espera_min' => 30]);

        $this->api('caja1')->postJson('/api/pedidos', $this->cuerpoMockup())->assertCreated()->assertJsonPath('tiempo_espera_min', 30);
        $this->assertNull($antes->fresh()->tiempo_espera_min);     // los anteriores no cambian

        $this->api('cocina1')->postJson('/api/cocina/arroz', ['agotado' => false])->assertJson(['arroz_agotado' => false, 'espera_min' => null]);
        $this->api('caja1')->postJson('/api/pedidos', $this->cuerpoMockup())->assertCreated()->assertJsonPath('tiempo_espera_min', null);
    }

    public function test_solo_cocina_marca_el_arroz(): void
    {
        $this->api('caja1')->postJson('/api/cocina/arroz', ['agotado' => true])->assertForbidden();
        $this->api('admin')->postJson('/api/cocina/arroz', [])->assertStatus(422);
        $this->postJson('/api/cocina/arroz', ['agotado' => true])->assertOk();
    }

    // ---------- Menú y tarifas (SCRUM-35 y 55) ----------

    private function categoria(string $nombre): int
    {
        return CategoriaProducto::where('nombre', $nombre)->value('id');
    }

    public function test_un_item_nuevo_activo_se_ofrece_con_su_precio(): void
    {
        $this->comoWeb('admin')->get('/menu')->assertOk()->assertSee('Nuevo ítem')->assertSee('Pollo económico pierna')->assertSee('Recargo por lluvia');
        $this->get('/menu/nuevo')->assertOk()->assertSee('Seleccione una categoría')->assertSee('Activo en el menú');

        $this->post('/menu', ['nombre' => '  Alitas  picantes ', 'categoria_id' => $this->categoria('Pollo'), 'precio' => '15.50', 'disponible' => '1'])
            ->assertRedirect('/menu');
        $this->post('/menu', ['nombre' => 'Plátano frito', 'categoria_id' => $this->categoria('Extra'), 'precio' => 5])->assertRedirect('/menu');
        $this->get('/menu')->assertSeeInOrder(['Alitas picantes', 'Bs 15.50', 'Activo', 'Plátano frito', 'Inactivo']);

        $menu = $this->api('caja1')->getJson('/api/menu')->json();
        $nuevo = collect($menu['platos'])->firstWhere('nombre', 'Alitas picantes');
        $this->assertEquals(15.5, $nuevo['precio']);
        $this->assertNull(collect($menu['extras'])->firstWhere('nombre', 'Plátano frito'));     // inactivo: no se ofrece

        $this->postJson('/api/pedidos/calcular', ['platos' => [['producto_id' => $nuevo['id'], 'cantidad' => 2]], 'tipo_entrega' => 'llevar'])
            ->assertOk()->assertJsonPath('total', 31);
        $this->postJson('/api/pedidos/calcular', [
            'platos' => [['producto_id' => $nuevo['id'], 'cantidad' => 1]],
            'extras' => [['producto_id' => $this->idProducto('Plátano frito'), 'cantidad' => 1]],
            'tipo_entrega' => 'llevar',
        ])->assertStatus(422);
    }

    public function test_el_item_nuevo_necesita_nombre_unico_categoria_y_precio_mayor_que_cero(): void
    {
        $this->comoWeb('admin');
        $total = Producto::count();
        $ok = ['nombre' => 'Nuggets', 'categoria_id' => $this->categoria('Pollo'), 'precio' => 10, 'disponible' => '1'];

        $this->post('/menu', ['nombre' => '   '] + $ok)->assertSessionHasErrors('nombre');
        $this->post('/menu', ['nombre' => 'porcion de PAPA'] + $ok)->assertSessionHasErrors(['nombre' => 'Ya existe un ítem con ese nombre.']);
        $this->post('/menu', ['categoria_id' => ''] + $ok)->assertSessionHasErrors('categoria_id');
        $this->post('/menu', ['precio' => 0] + $ok)->assertSessionHasErrors('precio');
        $this->post('/menu', ['precio' => -3] + $ok)->assertSessionHasErrors('precio');
        $this->post('/menu', ['precio' => '10.30'] + $ok)->assertSessionHasErrors('precio');     // no se puede contar
        $this->assertSame($total, Producto::count());
    }

    public function test_cambiar_precios_y_tarifas_afecta_a_los_pedidos_nuevos(): void
    {
        $this->api('caja1');
        $antes = $this->pedidoDelMockup();
        $salchipapa = Producto::where('nombre', 'Salchipapa')->firstOrFail();
        $viana = ZonaDelivery::where('nombre', 'Viana')->firstOrFail();

        $this->comoWeb('admin')->get("/menu/{$salchipapa->id}/editar")->assertOk()->assertSee('Guardar cambios');
        $this->put("/menu/{$salchipapa->id}", ['nombre' => 'Salchipapa', 'categoria_id' => $salchipapa->categoria_id, 'precio' => 20, 'disponible' => '1'])
            ->assertRedirect('/menu');
        $this->put("/zonas/{$viana->id}", ['nombre' => 'Viana', 'tarifa_base' => 10, 'recargo_lluvia' => 1, 'activo' => '1'])->assertSessionHasNoErrors();
        $this->put('/zonas/lluvia', ['recargo_lluvia' => 2])->assertRedirect('/menu');
        $this->assertSame([2.0], ZonaDelivery::pluck('recargo_lluvia')->map(fn ($v) => (float) $v)->unique()->values()->all());

        // 67 + 4 (salchipapa) + 2 (tarifa) + 1 (lluvia)
        $this->api('caja1')->postJson('/api/pedidos/calcular', array_diff_key($this->cuerpoMockup(), ['metodo_pago' => 0, 'billetes' => 0]))
            ->assertOk()->assertJsonPath('total', 74);
        $this->assertEquals(67, $antes->fresh()->total);
        $this->assertEquals(16, $antes->detalles()->where('producto_id', $salchipapa->id)->value('precio_unitario'));
    }

    public function test_de_los_recargos_solo_se_cambia_el_precio(): void
    {
        $recargo = Producto::where('nombre', 'Pura papa (recargo)')->firstOrFail();
        $this->comoWeb('admin')->get("/menu/{$recargo->id}/editar")->assertOk()->assertDontSee('name="nombre"', false);
        $this->put("/menu/{$recargo->id}", ['nombre' => 'Otra cosa', 'precio' => 2])->assertRedirect('/menu');

        $recargo->refresh();
        $this->assertSame('Pura papa (recargo)', $recargo->nombre);
        $this->assertTrue($recargo->disponible);
        $this->assertEquals(2, $this->api('caja1')->getJson('/api/menu')->json('recargo_pura_papa'));
    }

    public function test_sin_el_modulo_menu_no_se_agregan_items(): void
    {
        $total = Producto::count();
        foreach (['caja1', 'cocina1'] as $login) {
            $this->comoWeb($login)->get('/menu')->assertForbidden();
            $this->post('/menu', ['nombre' => 'Nuggets', 'categoria_id' => $this->categoria('Pollo'), 'precio' => 10])->assertForbidden();
        }
        $this->assertSame($total, Producto::count());
    }

    // ---------- Resumen del día y reporte semanal (SCRUM-27 y 45) ----------

    private function compra(string $fecha, float $total): void
    {
        CompraProveedor::create([
            'proveedor_id' => Proveedor::firstOrCreate(['nombre' => 'Distribuidora'])->id, 'usuario_id' => $this->usuario('admin')->id,
            'fecha_trabajo' => $fecha, 'producto_descripcion' => 'Gaseosa', 'cantidad' => 1, 'precio_unitario' => $total, 'total' => $total,
        ]);
    }

    public function test_el_resumen_del_dia_muestra_ventas_cobros_delivery_y_compras(): void
    {
        $this->api('caja1');
        $this->pedidoDelMockup();                                                    // efectivo 67, delivery 9
        $this->pedidoDelMockup(['metodo_pago' => 'mixto', 'billetes' => null, 'monto_efectivo' => 20]);   // 20 + 47 QR
        $anulado = $this->pedidoDelMockup();
        $this->postJson("/api/pedidos/{$anulado->id}/anular")->assertOk();
        $this->compra('2026-11-05', 180);

        $r = $this->comoWeb('admin')->get('/resumen')->assertOk()
            ->assertSee('Fecha de trabajo: 05/11/2026')->assertSee('se actualiza', false)->assertSee('data-cada="30"', false)->assertSee('js/resumen.js', false)
            ->assertSee('Pedidos del día: 2 · Pendientes: 2 · En preparación: 0');
        $r->assertSeeInOrder([
            'Ventas totales', 'Bs 134', 'Efectivo', 'Bs 87', 'QR', 'Bs 47', 'Delivery (tarifas)', 'Bs 18', 'Compras de bebidas', 'Bs 180', 'Últimos pedidos', 'Anulado',
        ]);

        $this->get('/resumen/datos')->assertOk()->assertSee('Ventas totales')->assertDontSee('<html', false);
        $this->comoWeb('caja1')->get('/resumen')->assertForbidden();
        $this->get('/resumen/datos')->assertForbidden();
    }

    public function test_el_reporte_semanal_suma_sus_fechas(): void
    {
        $this->api('caja1');
        $lunes = $this->pedidoDelMockup();
        $lunes->update(['fecha_trabajo' => '2026-11-02']);
        $this->pedidoDelMockup(['metodo_pago' => 'qr', 'billetes' => null]);         // jueves 05
        $fuera = $this->pedidoDelMockup();
        $fuera->update(['fecha_trabajo' => '2026-10-31']);                          // semana anterior
        $this->compra('2026-11-03', 120);

        $r = $this->comoWeb('admin')->get('/reportes/semanal')->assertOk()->assertSee('02/11/2026 al 08/11/2026');
        $r->assertSeeInOrder(['Lun 02/11/2026', 'Mar 03/11/2026', 'Bs 120', 'Jue 05/11/2026 (hoy)', 'Total de la semana', 'Bs 134', 'Bs 67', 'Bs 67', 'Bs 18', 'Bs 120']);
        $r->assertDontSee('Mié 04/11/2026')->assertDontSee('Sáb 31/10/2026');

        $semana = app(Reportes::class)->totalesPorFecha(Carbon::parse('2026-11-02'), Carbon::parse('2026-11-08'));
        $total = Reportes::sumar($semana);
        foreach (['ventas', 'efectivo', 'qr', 'delivery', 'compras'] as $campo) {
            $this->assertEquals($semana->sum($campo), $total[$campo], $campo);
        }

        $this->get('/reportes/semanal?semana=2026-10-26')->assertOk()->assertSee('Sáb 31/10/2026')->assertDontSee('Lun 02/11/2026');
        $this->get('/reportes/semanal?semana=cualquiera')->assertOk()->assertSee('Lun 02/11/2026');
        $this->comoWeb('caja1')->get('/reportes/semanal')->assertForbidden();
    }

    // ---------- Historial de cajas (SCRUM-44) ----------

    public function test_el_historial_de_cajas_muestra_busca_pagina_e_imprime(): void
    {
        $this->api('caja1');
        $this->pedidoDelMockup();
        $this->postJson('/api/caja/cerrar', ['conteo' => [20000 => 1, 5000 => 1, 500 => 1, 200 => 1, 100 => 1], 'qr_en_cuenta' => 0])->assertOk();
        Carbon::setTestNow('2026-11-05 22:00:00');
        for ($i = 0; $i < 10; $i++) {
            $c = $this->abrirCaja([10000 => 1], 'admin');
            app(Caja::class)->cerrar($c, $this->usuario('admin'), [10000 => 1], 0);
        }
        $abierta = $this->abrirCaja([5000 => 1], 'admin');
        $this->pedidoDelMockup();

        // 12 cajas: 10 por página; la abierta muestra sus ventas del momento y no se imprime.
        $r = $this->comoWeb('admin')->get('/cajas')->assertOk()->assertSee('Mostrando 10 de 12 cajas · Página 1 de 2');
        $r->assertSeeInOrder(['Abierta', '05/11 22:00', '—', 'Bs 58', 'Bs 0', 'Bs 108', 'Cerrada']);
        $r->assertDontSee("/cajas/{$abierta->id}/arqueo", false);
        $this->get('/cajas?page=2')->assertSee('Mostrando 2 de 12 cajas')->assertSeeInOrder(['caja1', 'Bs 58', 'Bs 258', 'Imprimir arqueo']);
        $this->get('/cajas?por=25')->assertSee('Mostrando 12 de 12 cajas');
        $this->get('/cajas?por=999')->assertSee('Mostrando 10 de 12 cajas');

        $this->get('/cajas?buscar=caja1')->assertSee('Mostrando 1 de 1 cajas');
        $this->get("/cajas?buscar={$abierta->id}")->assertSee('Mostrando 1 de 1 cajas');
        $this->get('/cajas?buscar=abierta')->assertSee('Mostrando 1 de 1 cajas');
        $this->get('/cajas?buscar=05/11')->assertSee('de 12 cajas');
        $this->get('/cajas?buscar=01/01/2020')->assertSee('Ninguna caja coincide');
        $this->get('/cajas?buscar=%25')->assertSee('Ninguna caja coincide');

        $this->get("/cajas/{$this->caja->id}/arqueo")->assertOk()->assertSee("Arqueo de la caja N° {$this->caja->id}")->assertSee('window.print()', false);
        $this->get("/cajas/{$abierta->id}/arqueo")->assertRedirect('/cajas');
    }

    public function test_la_cajera_no_entra_al_historial_de_cajas(): void
    {
        $this->comoWeb('caja1')->get('/cajas')->assertForbidden();
        $this->get("/cajas/{$this->caja->id}/arqueo")->assertForbidden();
    }

    // ---------- Crear usuarios (SCRUM-54) ----------

    private function nuevoUsuario(array $cambios = []): array
    {
        return array_merge([
            'nombre_completo' => 'Ana Flores', 'usuario' => 'aflores', 'email' => 'ana@gmail.com',
            'password' => 'Secreta123', 'password_confirmation' => 'Secreta123',
            'roles' => [Rol::where('nombre', 'Cajera')->value('id')],
        ], $cambios);
    }

    public function test_la_propietaria_crea_una_cuenta_activa_con_sus_roles(): void
    {
        $this->comoWeb('admin')->get('/usuarios')->assertSee('Nuevo usuario')->assertSee('Gestionar roles');
        $this->get('/usuarios/nuevo')->assertOk()->assertSee('Repetir contraseña')->assertSee('Roles (uno o varios)');
        $this->post('/usuarios', $this->nuevoUsuario())->assertRedirect('/usuarios')->assertSessionHas('ok');

        $nueva = $this->usuario('aflores');
        $this->assertTrue($nueva->activo);
        $this->assertSame(Usuario::ACTIVO, $nueva->estado);
        $this->assertNotSame('Secreta123', $nueva->password);
        $this->assertTrue(Hash::check('Secreta123', $nueva->password));

        // Ingresa sin aprobación y usa solo lo de su rol.
        $this->app['auth']->forgetGuards();
        $login = $this->postJson('/api/login', ['usuario' => 'aflores', 'password' => 'Secreta123'])->assertOk();
        $this->assertSame(['pedidos', 'caja'], $login->json('usuario.modulos'));
        $this->withToken($login->json('token'))->getJson('/api/menu')->assertOk();
        $this->getJson('/api/cocina')->assertForbidden();
        $this->actingAs($nueva)->get('/caja')->assertOk();
        $this->get('/resumen')->assertForbidden();
    }

    public function test_no_se_crea_la_cuenta_repetida_o_incompleta(): void
    {
        $this->comoWeb('admin')->post('/usuarios', $this->nuevoUsuario())->assertSessionHasNoErrors();
        $total = Usuario::count();

        $this->post('/usuarios', $this->nuevoUsuario(['email' => 'otra@gmail.com']))->assertSessionHasErrors('usuario');
        $this->post('/usuarios', $this->nuevoUsuario(['usuario' => 'otra']))->assertSessionHasErrors('email');
        $otra = ['usuario' => 'otra', 'email' => 'otra@gmail.com'];
        $this->post('/usuarios', $this->nuevoUsuario($otra + ['nombre_completo' => '']))->assertSessionHasErrors('nombre_completo');
        $this->post('/usuarios', $this->nuevoUsuario($otra + ['password_confirmation' => 'Distinta123']))->assertSessionHasErrors('password');
        $this->post('/usuarios', $this->nuevoUsuario($otra + ['roles' => []]))->assertSessionHasErrors('roles');
        $this->assertSame($total, Usuario::count());
    }

    public function test_solo_la_propietaria_crea_usuarios_y_roles(): void
    {
        $total = Usuario::count();
        foreach (['caja1', 'cocina1'] as $login) {
            $this->comoWeb($login)->get('/usuarios/nuevo')->assertForbidden();
            $this->post('/usuarios', $this->nuevoUsuario())->assertForbidden();
            $this->get('/roles')->assertForbidden();
            $this->post('/roles', ['nombre' => 'Ayudante', 'modulos' => ['cocina']])->assertForbidden();
        }
        $this->assertSame($total, Usuario::count());
        $this->assertSame(3, Rol::count());
    }

    // ---------- Crear roles (SCRUM-49) ----------

    private function crearRol(array $modulos = ['pedidos', 'cocina'], string $nombre = 'Ayudante'): Rol
    {
        $this->comoWeb('admin')->post('/roles', ['nombre' => $nombre, 'modulos' => $modulos])->assertRedirect('/roles')->assertSessionHasNoErrors();

        return Rol::where('nombre', $nombre)->firstOrFail();
    }

    private function conRol(Rol $rol, string $login = 'ayuda1'): Usuario
    {
        $u = Usuario::create(['nombre_completo' => 'Ayudante de Prueba', 'usuario' => $login, 'password' => Hash::make(self::CLAVE), 'activo' => true, 'estado' => Usuario::ACTIVO]);
        $u->roles()->sync([$rol->id]);

        return $u;
    }

    public function test_los_roles_base_tienen_sus_modulos(): void
    {
        $this->assertSame(['pedidos', 'cocina', 'caja', 'compras', 'menu', 'reportes'], $this->usuario('admin')->modulos());
        $this->assertSame(['pedidos', 'caja'], $this->usuario('caja1')->modulos());
        $this->assertSame(['cocina'], $this->usuario('cocina1')->modulos());
        $this->assertSame(3, Rol::where('es_base', true)->count());
    }

    public function test_un_rol_nuevo_se_puede_asignar_y_pedir_al_registrarse(): void
    {
        $rol = $this->crearRol();
        $this->get('/roles')->assertSeeInOrder(['Ayudante', 'Pedidos y cobro, cocina', 'Creado', 'Editar', 'Eliminar']);
        $this->get('/usuarios/nuevo')->assertSee('Ayudante');
        $this->get('/usuarios')->assertSee('Rol creado: pedidos y cobro, cocina');
        $this->post('/usuarios/' . $this->usuario('caja1')->id . '/roles', ['roles' => [$rol->id]])->assertSessionHasNoErrors();

        // Registro desde la app y desde la web.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/registro/roles')->assertOk()->assertExactJson(['roles' => ['Cajera', 'Cocina', 'Ayudante']]);
        $this->get('/registro')->assertOk()->assertSee('<option value="Ayudante"', false)->assertDontSee('<option value="Propietaria"', false);
        $this->postJson('/api/registro', [
            'nombre_completo' => 'Pedro Gil', 'usuario' => 'pgil', 'email' => 'pgil@gmail.com',
            'password' => 'Secreta123', 'password_confirmation' => 'Secreta123', 'rol' => 'Ayudante',
        ])->assertCreated();
        $this->assertSame($rol->id, $this->usuario('pgil')->rol_solicitado_id);
    }

    public function test_el_nombre_del_rol_no_se_repite(): void
    {
        $this->crearRol();
        foreach (['Ayudante', 'AYUDANTE', ' cajera '] as $nombre) {
            $this->post('/roles', ['nombre' => $nombre, 'modulos' => ['caja']])->assertSessionHasErrors('nombre');
        }
        $this->post('/roles', ['nombre' => 'Sin módulos'])->assertSessionHasErrors('modulos');
        $this->post('/roles', ['nombre' => 'Raro', 'modulos' => ['usuarios']])->assertSessionHasErrors('modulos.0');
        $this->assertSame(4, Rol::count());
    }

    public function test_el_usuario_del_rol_usa_solo_sus_modulos_y_el_cambio_se_aplica(): void
    {
        $rol = $this->crearRol(['reportes']);
        $u = $this->conRol($rol);

        $this->actingAs($u)->get('/panel')->assertSee('Resumen del día')->assertSee('Reporte semanal')
            ->assertDontSee('Abrir la caja contando')->assertDontSee('Crear cuentas y roles');
        $this->get('/resumen')->assertOk();
        $this->get('/reportes/semanal')->assertOk();
        foreach (['/historial', '/caja', '/menu', '/compras', '/usuarios', '/roles', '/cajas'] as $ruta) {
            $this->get($ruta)->assertForbidden();
        }
        $this->api('ayuda1');
        foreach (['/api/menu', '/api/cocina', '/api/caja', '/api/pedidos'] as $ruta) {
            $this->getJson($ruta)->assertForbidden();
        }

        $this->comoWeb('admin')->get("/roles/{$rol->id}/editar")->assertOk()->assertSee('Editar rol: Ayudante');
        $this->put("/roles/{$rol->id}", ['modulos' => ['cocina', 'menu']])->assertRedirect('/roles');

        $this->actingAs($u->fresh())->get('/resumen')->assertForbidden();
        $this->get('/menu')->assertOk();
        $this->api('ayuda1')->getJson('/api/cocina')->assertOk();
        $this->getJson('/api/yo')->assertJsonPath('modulos', ['cocina', 'menu']);
    }

    public function test_un_rol_con_pedidos_toma_pedidos_pero_no_toca_la_caja(): void
    {
        $this->conRol($this->crearRol(['pedidos']));
        $this->api('ayuda1');
        $pedido = $this->pedidoDelMockup();
        $this->getJson("/api/pedidos/{$pedido->id}")->assertOk();
        $this->postJson("/api/pedidos/{$pedido->id}/anular")->assertOk();
        $this->getJson('/api/caja')->assertForbidden();
    }

    public function test_no_se_eliminan_los_roles_base_ni_los_que_tienen_usuarios(): void
    {
        foreach (Rol::all() as $base) {
            $this->comoWeb('admin')->delete("/roles/{$base->id}")->assertSessionHasErrors('rol');
            $this->put("/roles/{$base->id}", ['modulos' => ['reportes']])->assertSessionHasErrors('rol');
        }
        $this->assertSame(3, Rol::count());
        $this->assertSame(['cocina'], $this->usuario('cocina1')->modulos());

        $rol = $this->crearRol();
        $u = $this->conRol($rol);
        $this->delete("/roles/{$rol->id}")->assertSessionHasErrors('rol');
        $u->roles()->detach();
        $u->update(['estado' => Usuario::PENDIENTE, 'rol_solicitado_id' => $rol->id]);
        $this->delete("/roles/{$rol->id}")->assertSessionHasErrors('rol');
        $u->update(['estado' => Usuario::RECHAZADO]);
        $this->delete("/roles/{$rol->id}")->assertRedirect('/roles')->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('rol', ['id' => $rol->id]);
        $this->assertDatabaseMissing('rol_modulo', ['rol_id' => $rol->id]);
    }
}
