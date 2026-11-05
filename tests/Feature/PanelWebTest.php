<?php

namespace Tests\Feature;

use App\Models\CompraProveedor;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * Panel web de la propietaria (Blade + sesión): compras de bebidas, reportes y roles.
 * Ejecutar con:  php artisan test --filter=PanelWebTest
 */
class PanelWebTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function comoWeb(string $usuario): static
    {
        return $this->actingAs(Usuario::where('usuario', $usuario)->firstOrFail());
    }

    public function test_compra_de_bebidas_se_guarda_con_precio_unitario(): void
    {
        $this->comoWeb('admin');
        $this->post('/compras', [
            'proveedor_id' => 1, 'producto_descripcion' => 'Coca-Cola 2 L', 'cantidad' => 12, 'total' => 120, 'fecha_trabajo' => now()->toDateString(),
        ])->assertRedirect('/compras');

        $c = CompraProveedor::first();
        $this->assertEquals(10, $c->precio_unitario);
        $this->get('/compras')->assertOk()->assertSee('Coca-Cola 2 L')->assertSee('Bs 120');
    }

    public function test_compra_invalida_se_rechaza(): void
    {
        $this->comoWeb('admin');
        $this->post('/compras', ['proveedor_id' => 1, 'producto_descripcion' => '', 'cantidad' => 0, 'total' => -5, 'fecha_trabajo' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['producto_descripcion', 'cantidad', 'total', 'fecha_trabajo']);
        $this->assertEquals(0, CompraProveedor::count());
    }

    public function test_reportes_de_platos_y_de_horas_con_pedidos_hechos_desde_la_app(): void
    {
        // Los pedidos los registra la cajera desde la app (API); la propietaria los ve en el panel web.
        $this->apiComo('caja1');
        $this->pedidoDelMockup();   // 1 pollo (pierna) + 1 pollo (pecho) + 1 salchipapa
        $this->pedidoDelMockup();

        $this->comoWeb('admin');
        $this->get('/reportes/platos')->assertOk()->assertSee('Total del rango')->assertViewHas('totales', ['Pollo' => 4, 'Salchipapa' => 2, 'Hamburguesa' => 0]);
        $this->get('/reportes/horas')->assertOk()->assertViewHas('horas', fn ($h) => array_sum($h) === 2)->assertSee('Hora de mayor demanda');
        $this->get('/reportes/horas?desde=2026-01-10&hasta=2026-01-01')->assertSessionHasErrors('hasta');
    }

    public function test_el_panel_web_es_solo_de_la_propietaria(): void
    {
        foreach (['caja1', 'cocina1'] as $u) {
            $this->comoWeb($u);
            foreach (['/compras', '/reportes/platos', '/reportes/horas', '/usuarios'] as $ruta) {
                $this->get($ruta)->assertForbidden();
            }
        }

        $this->comoWeb('admin');
        foreach (['/compras', '/reportes/platos', '/reportes/horas', '/usuarios'] as $ruta) {
            $this->get($ruta)->assertOk();
        }
    }

    public function test_las_pantallas_de_la_app_ya_no_existen_en_la_web(): void
    {
        $this->comoWeb('admin');
        foreach (['/pedidos', '/pedidos/nuevo/platos', '/cocina', '/caja'] as $ruta) {
            $this->get($ruta)->assertNotFound();
        }
    }

    public function test_el_invitado_no_entra_a_ninguna_pantalla(): void
    {
        foreach (['/panel', '/compras', '/reportes/platos', '/usuarios'] as $ruta) {
            $this->get($ruta)->assertRedirect('/login');
        }
    }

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
}
