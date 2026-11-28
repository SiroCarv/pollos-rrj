<?php

namespace Tests\Feature;

use App\Models\Pedido;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\ZonaDelivery;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * Panel web (Blade + sesión): permisos por rol, usuarios y roles (SCRUM-37), aprobación de cuentas (SCRUM-38)
 * y zonas de delivery (SCRUM-40).
 * Ejecutar con:  php artisan test --filter=PanelWebTest
 */
class PanelWebTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    private const RUTAS_PANEL = ['/usuarios', '/zonas', '/zonas/nueva'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->abrirCaja();
    }

    private function comoWeb(string $usuario): static
    {
        return $this->actingAs(Usuario::where('usuario', $usuario)->firstOrFail());
    }

    // ---------- Acceso al panel ----------

    public function test_el_panel_web_es_solo_de_la_propietaria(): void
    {
        foreach (['caja1', 'cocina1'] as $u) {
            $this->comoWeb($u);
            foreach (self::RUTAS_PANEL as $ruta) {
                $this->get($ruta)->assertForbidden();
            }
        }

        $this->comoWeb('admin');
        foreach (self::RUTAS_PANEL as $ruta) {
            $this->get($ruta)->assertOk();
        }
    }

    public function test_la_pantalla_sin_permiso_solo_nombra_lo_que_existe(): void
    {
        $this->comoWeb('caja1')->get('/zonas')->assertForbidden()
            ->assertSee('No tiene permiso para esta sección')
            ->assertSee('zonas de delivery')->assertSee('Sí puede abrir la caja');
    }

    public function test_el_invitado_no_entra_a_ninguna_pantalla(): void
    {
        foreach (['/panel', '/usuarios', '/zonas', '/zonas/nueva'] as $ruta) {
            $this->get($ruta)->assertRedirect('/login');
        }
    }

    public function test_lo_del_sprint_5_todavia_no_existe(): void
    {
        $this->comoWeb('admin');
        // Resumen del día, historiales, reporte semanal y gestión del menú son del Sprint 5.
        foreach (['/resumen', '/historial', '/menu', '/cajas', '/reportes/semanal'] as $ruta) {
            $this->get($ruta)->assertNotFound();
        }
        // Los pedidos y la cocina se trabajan en la app, no en la web.
        foreach (['/pedidos', '/pedidos/nuevo/platos', '/cocina'] as $ruta) {
            $this->get($ruta)->assertNotFound();
        }
        $this->assertFalse(Schema::hasColumn('pedido', 'tiempo_espera_min'));
        $this->assertFalse(Schema::hasTable('rol_modulo'));
    }

    public function test_el_panel_solo_ofrece_lo_que_ya_existe(): void
    {
        $this->comoWeb('admin')->get('/panel')->assertOk()
            ->assertSee('Caja')->assertSee('Zonas de delivery')->assertSee('Usuarios y roles')
            ->assertDontSee('Próximamente')->assertDontSee('Historial')
            ->assertDontSee('Menú y tarifas')->assertDontSee('Resumen del día')->assertDontSee('Reporte semanal');
    }

    // ---------- Usuarios y roles (SCRUM-37) ----------

    public function test_la_propietaria_asigna_roles_pero_no_se_quita_el_suyo(): void
    {
        $this->comoWeb('admin');
        $caja = Usuario::where('usuario', 'caja1')->first();
        $rolCocina = Rol::where('nombre', 'Cocina')->value('id');
        $rolCajera = Rol::where('nombre', 'Cajera')->value('id');

        $this->post("/usuarios/{$caja->id}/roles", ['roles' => [$rolCajera, $rolCocina]])->assertSessionHas('ok');
        $this->assertTrue($caja->fresh()->tieneRol('Cocina'));

        $this->post("/usuarios/{$caja->id}/roles", [])->assertSessionHasErrors('roles');

        $admin = Usuario::where('usuario', 'admin')->first();
        $this->post("/usuarios/{$admin->id}/roles", ['roles' => [$rolCajera]])->assertSessionHasErrors('roles');
        $this->assertTrue($admin->fresh()->tieneRol('Propietaria'));
    }

    public function test_la_propietaria_tiene_los_tres_roles(): void
    {
        $this->assertEquals(['Cajera', 'Cocina', 'Propietaria'], Usuario::where('usuario', 'admin')->first()->roles->pluck('nombre')->sort()->values()->all());
    }

    // ---------- Aprobación de cuentas (SCRUM-38) ----------

    private function solicitud(string $usuario = 'mrojas', string $rol = 'Cocina'): Usuario
    {
        $this->postJson('/api/registro', [
            'nombre_completo' => 'María Rojas', 'usuario' => $usuario, 'email' => $usuario . '@example.com', 'password' => 'Clave2026*', 'password_confirmation' => 'Clave2026*', 'rol' => $rol,
        ])->assertCreated();

        return Usuario::where('usuario', $usuario)->firstOrFail();
    }

    public function test_la_propietaria_ve_las_solicitudes_y_aprueba_con_el_rol_pedido(): void
    {
        $nueva = $this->solicitud();

        $this->comoWeb('admin')->get('/usuarios')->assertOk()
            ->assertSee('mrojas')->assertSee('Pendiente')->assertSee('Aprobar')->assertSee('Rechazar')->assertSee('solicitud de acceso pendiente');

        $this->post("/usuarios/{$nueva->id}/aprobar")->assertSessionHas('ok');

        $nueva->refresh();
        $this->assertEquals('activo', $nueva->estado);
        $this->assertTrue($nueva->activo);
        $this->assertEquals(['Cocina'], $nueva->roles->pluck('nombre')->all());
        $this->post("/usuarios/{$nueva->id}/aprobar")->assertSessionHasErrors('usuario');   // ya estaba aprobada
    }

    public function test_la_propietaria_rechaza_una_solicitud(): void
    {
        $nueva = $this->solicitud('jperez', 'Cajera');

        $this->comoWeb('admin')->post("/usuarios/{$nueva->id}/rechazar")->assertSessionHas('ok');

        $nueva->refresh();
        $this->assertEquals('rechazado', $nueva->estado);
        $this->assertFalse($nueva->activo);
        $this->assertEquals(0, $nueva->roles()->count());
        $this->post("/usuarios/{$nueva->id}/rechazar")->assertSessionHasErrors('usuario');
    }

    public function test_no_se_asignan_roles_a_una_cuenta_sin_aprobar(): void
    {
        $nueva = $this->solicitud();
        $this->comoWeb('admin')->post("/usuarios/{$nueva->id}/roles", ['roles' => [Rol::where('nombre', 'Cajera')->value('id')]])->assertSessionHasErrors('roles');
        $this->assertEquals(0, $nueva->roles()->count());
    }

    public function test_cajera_y_cocina_no_pueden_aprobar_cuentas(): void
    {
        $nueva = $this->solicitud();
        foreach (['caja1', 'cocina1'] as $u) {
            $this->comoWeb($u)->post("/usuarios/{$nueva->id}/aprobar")->assertForbidden();
            $this->post("/usuarios/{$nueva->id}/rechazar")->assertForbidden();
        }
        $this->assertEquals('pendiente', $nueva->fresh()->estado);
    }

    // ---------- Zonas de delivery (SCRUM-40) ----------

    public function test_la_lista_de_zonas_muestra_los_barrios_y_sus_tarifas(): void
    {
        $this->comoWeb('admin')->get('/zonas')->assertOk()
            ->assertSee('Villa Sol 1')->assertSee('Viana')->assertSee('Bs 8')->assertSee('Jorori')->assertSee('Bs 10')
            ->assertSee('Nueva zona')->assertSee('Editar')->assertSee('Eliminar');
    }

    // ---------- SCRUM-50: botón de orden A–Z / Z–A y búsqueda ----------

    public function test_el_boton_ordena_las_zonas_de_la_a_a_la_z_y_de_la_z_a_la_a(): void
    {
        $this->comoWeb('admin')->post('/zonas', ['nombre' => 'alto Perú', 'tarifa_base' => 9, 'activo' => '1']);
        $this->post('/zonas', ['nombre' => 'Villa Sol 10', 'tarifa_base' => 6, 'activo' => '1']);
        $registro = ['Villa Sol 1', 'Villa Sol 2', 'Villa Arturo', 'Tundi', 'Viana', 'Jorori', 'alto Perú', 'Villa Sol 10'];
        $az = ['alto Perú', 'Jorori', 'Tundi', 'Viana', 'Villa Arturo', 'Villa Sol 1', 'Villa Sol 2', 'Villa Sol 10'];
        $filas = fn (array $nombres) => array_map(fn ($n) => 'data-barrio="' . $n . '"', $nombres);

        // Sin tocar el botón, la tabla sale como se registraron las zonas.
        $this->get('/zonas')->assertOk()->assertSeeInOrder($filas($registro), false)
            ->assertSee('value="az">Ordenar A–Z', false)->assertSee('js/zonas.js', false);
        $this->get('/zonas?orden=az')->assertSeeInOrder($filas($az), false)->assertSee('value="za">Ordenar Z–A', false);
        $this->get('/zonas?orden=za')->assertSeeInOrder($filas(array_reverse($az)), false)->assertSee('value="az">Ordenar A–Z', false);
        // Un valor desconocido no cambia el orden, y al buscar se conserva el elegido.
        $this->get('/zonas?orden=xx')->assertSeeInOrder($filas($registro), false);
        $this->get('/zonas?orden=za&buscar=villa')->assertSee('id="orden-zona" value="za"', false);

        // La aplicación móvil sigue mostrando los barrios en orden alfabético.
        $this->assertEquals($az, array_column($this->apiComo('caja1')->getJson('/api/menu')->json('zonas'), 'nombre'));
    }

    public function test_la_propietaria_busca_una_zona_por_parte_del_nombre(): void
    {
        $this->comoWeb('admin');
        $oculta = fn (string $html, string $barrio) => (bool) preg_match('/data-barrio="' . preg_quote($barrio, '/') . '"\s+hidden/', $html);

        $html = $this->get('/zonas?buscar=VILLA')->assertOk()->assertSee('value="VILLA"', false)->getContent();
        foreach (['Villa Arturo', 'Villa Sol 1', 'Villa Sol 2'] as $barrio) {
            $this->assertFalse($oculta($html, $barrio), $barrio);
        }
        foreach (['Jorori', 'Tundi', 'Viana'] as $barrio) {
            $this->assertTrue($oculta($html, $barrio), $barrio);
        }
        $this->assertStringContainsString('<tr id="sin-resultados"  hidden >', $html);

        $html = $this->get('/zonas?buscar=zzz')->assertOk()->getContent();
        $this->assertTrue($oculta($html, 'Viana'));
        $this->assertStringNotContainsString('<tr id="sin-resultados"  hidden >', $html);
    }

    public function test_agregar_una_zona(): void
    {
        $this->comoWeb('admin')->post('/zonas', ['nombre' => 'Los Pinos', 'tarifa_base' => 9, 'activo' => '1'])->assertRedirect('/zonas');

        $zona = ZonaDelivery::where('nombre', 'Los Pinos')->firstOrFail();
        $this->assertEquals(9, $zona->tarifa_base);
        $this->assertEquals(1, $zona->recargo_lluvia);
        $this->assertTrue($zona->activo);
        $this->get('/zonas')->assertSee('Los Pinos');

        // La app ya la ve al armar un pedido nuevo.
        $this->apiComo('caja1')->getJson('/api/menu')->assertOk()->assertJsonCount(7, 'zonas');
    }

    public function test_la_zona_no_puede_quedar_vacia_ni_repetirse(): void
    {
        $this->comoWeb('admin');
        $this->post('/zonas', ['nombre' => '', 'tarifa_base' => 5])->assertSessionHasErrors('nombre');
        $this->post('/zonas', ['nombre' => 'Viana', 'tarifa_base' => 5])->assertSessionHasErrors('nombre');
        $this->post('/zonas', ['nombre' => 'Nueva', 'tarifa_base' => 0])->assertSessionHasErrors('tarifa_base');
        $this->post('/zonas', ['nombre' => 'Nueva', 'tarifa_base' => 'mucho'])->assertSessionHasErrors('tarifa_base');
        $this->assertEquals(6, ZonaDelivery::count());
    }

    public function test_editar_una_zona_cambia_la_tarifa_de_los_pedidos_nuevos_pero_no_la_de_los_anteriores(): void
    {
        $viana = ZonaDelivery::where('nombre', 'Viana')->first();
        $antes = $this->apiComo('caja1')->pedidoDelMockup();          // 58 + 8 + 1 = 67

        $this->comoWeb('admin')->get("/zonas/{$viana->id}/editar")->assertOk()->assertSee('Viana');
        $this->put("/zonas/{$viana->id}", ['nombre' => 'Viana', 'tarifa_base' => 12, 'recargo_lluvia' => 2, 'activo' => '1'])->assertRedirect('/zonas');

        $this->assertEquals(12, $viana->fresh()->tarifa_base);
        $this->apiComo('caja1');
        $this->assertEquals(72, $this->pedidoDelMockup()->total);     // 58 + 12 + 2
        $this->assertEquals(67, $antes->fresh()->total);
        $this->assertEquals(9, $antes->fresh()->costo_delivery);
    }

    public function test_una_zona_se_puede_editar_conservando_su_nombre_y_pausar(): void
    {
        $viana = ZonaDelivery::where('nombre', 'Viana')->first();
        $this->comoWeb('admin')->put("/zonas/{$viana->id}", ['nombre' => 'Viana', 'tarifa_base' => 8])->assertSessionHasNoErrors();

        // Sin marcar «Zona activa»: queda pausada y la app ya no la ofrece.
        $this->assertFalse($viana->fresh()->activo);
        $this->get('/zonas')->assertSee('Pausada');
        $this->apiComo('caja1')->getJson('/api/menu')->assertJsonCount(5, 'zonas');
        $this->postJson('/api/pedidos/calcular', ['platos' => [['producto_id' => $this->idProducto('Hamburguesa'), 'cantidad' => 1]], 'tipo_entrega' => 'delivery', 'zona_id' => $viana->id])
            ->assertStatus(422)->assertJsonValidationErrors('zona_id');
    }

    public function test_eliminar_una_zona_pide_confirmacion_y_conserva_el_historial(): void
    {
        $viana = ZonaDelivery::where('nombre', 'Viana')->first();
        $pedido = $this->apiComo('caja1')->pedidoDelMockup();

        $this->comoWeb('admin')->get("/zonas/{$viana->id}/eliminar")->assertOk()
            ->assertSee('Viana (Bs 8)')->assertSee('Los pedidos anteriores conservan su tarifa y su historial.');
        $this->delete("/zonas/{$viana->id}")->assertRedirect('/zonas');

        // Baja lógica: ya no aparece en la lista ni en la app, pero el pedido anterior sigue con su barrio y su tarifa.
        $this->get('/zonas')->assertDontSee("/zonas/{$viana->id}/editar", false);   // ya no está en la tabla
        $this->assertSoftDeleted('zona_delivery', ['id' => $viana->id, 'activo' => false]);   // se desactiva y no se borra
        $this->apiComo('caja1')->getJson('/api/menu')->assertJsonCount(5, 'zonas');
        $this->getJson("/api/pedidos/{$pedido->id}")->assertOk()->assertJsonPath('zona', 'Viana')->assertJsonPath('total', 67);
        $this->postJson('/api/pedidos', $this->cuerpoMockup())->assertStatus(422)->assertJsonValidationErrors('zona_id');

        // Se puede volver a crear una zona con el mismo nombre.
        $this->comoWeb('admin')->post('/zonas', ['nombre' => 'Viana', 'tarifa_base' => 8, 'activo' => '1'])->assertSessionHasNoErrors();
        $this->assertEquals(1, ZonaDelivery::where('nombre', 'Viana')->count());
        $this->get("/zonas/{$viana->id}/editar")->assertNotFound();
        $this->assertEquals(1, Pedido::count());
    }
}
