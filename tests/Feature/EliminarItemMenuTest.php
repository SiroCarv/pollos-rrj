<?php

namespace Tests\Feature;

use App\Models\CategoriaProducto;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\NegocioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * Eliminar ítems desde "Menú y tarifas".
 * Ejecutar con:  php artisan test --filter=EliminarItemMenuTest
 */
class EliminarItemMenuTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-05 20:00:00');
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): Usuario
    {
        return Usuario::where('usuario', 'admin')->firstOrFail();
    }

    public function test_deja_de_ofrecerse_y_los_pedidos_anteriores_lo_conservan(): void
    {
        $this->abrirCaja();
        $pedido = $this->apiComo('caja1')->pedidoDelMockup();
        $salsa = $this->idProducto('Salsa extra');
        $cuerpo = $this->cuerpoMockup();
        $total = $pedido->total;

        $this->actingAs($this->admin())->get('/menu')->assertSee('¿Eliminar Salsa extra del menú?', false);
        $this->delete("/menu/{$salsa}")->assertRedirect('/menu')->assertSessionHas('ok');

        $this->assertSoftDeleted('producto', ['id' => $salsa]);
        $this->get('/menu')->assertDontSee('¿Eliminar Salsa extra del menú?', false);
        $this->get("/menu/{$salsa}/editar")->assertNotFound();
        $this->get("/historial/{$pedido->id}")->assertOk()->assertSee('Salsa extra');
        $this->assertSame($total, Pedido::find($pedido->id)->total);

        // La app ya no lo recibe y un pedido armado con el menú anterior se rechaza sin romperse.
        $menu = $this->apiComo('caja1')->getJson('/api/menu')->assertOk()->json('extras');
        $this->assertNotContains('Salsa extra', array_column($menu, 'nombre'));
        $this->postJson('/api/pedidos', $cuerpo)->assertUnprocessable()->assertJsonValidationErrors('extras.0.producto_id');
        $this->getJson("/api/pedidos/{$pedido->id}")->assertOk()->assertSee('Salsa extra');
    }

    public function test_sin_su_recargo_la_opcion_deja_de_ofrecerse(): void
    {
        $this->abrirCaja();
        $anterior = $this->apiComo('caja1')->pedidoDelMockup();
        $conPapa = $this->cuerpoMockup();
        $papa = $this->idProducto('Pura papa (recargo)');

        $this->actingAs($this->admin())->get('/menu')->assertSee('La cajera ya no podrá elegir esa opción.', false);
        $this->delete("/menu/{$papa}")->assertRedirect('/menu')->assertSessionHas('ok');
        $this->assertSoftDeleted('producto', ['id' => $papa]);

        $menu = $this->apiComo('caja1')->getJson('/api/menu')->assertOk();
        $this->assertNull($menu->json('recargo_pura_papa'));
        $this->assertEquals(1, $menu->json('recargo_puro_arroz'));
        $this->postJson('/api/pedidos', $conPapa)->assertUnprocessable()->assertJsonValidationErrors('platos.0.pura_papa');

        // El pedido anterior conserva su pura papa y su total; sin la opción se sigue vendiendo.
        $this->assertSame($anterior->total, Pedido::find($anterior->id)->total);
        $this->getJson("/api/pedidos/{$anterior->id}")->assertOk()->assertSee('pura papa');
        unset($conPapa['platos'][0]['pura_papa']);
        $this->postJson('/api/pedidos', $conPapa)->assertCreated();
    }

    public function test_volver_a_crear_el_recargo_devuelve_la_opcion(): void
    {
        $this->actingAs($this->admin())->delete('/menu/' . $this->idProducto('Puro arroz (recargo)'));

        // Aunque se escriba distinto o se elija otra categoría, vuelve como recargo.
        $this->post('/menu', ['nombre' => 'puro arroz (recargo)', 'categoria_id' => CategoriaProducto::where('nombre', 'Pollo')->value('id'), 'precio' => 2])
            ->assertSessionHasNoErrors();

        $menu = $this->apiComo('caja1')->getJson('/api/menu')->assertOk();
        $this->assertEquals(2, $menu->json('recargo_puro_arroz'));
        $this->assertNotContains('Puro arroz (recargo)', array_column($menu->json('platos'), 'nombre'));
    }

    public function test_el_nombre_de_un_item_eliminado_se_puede_volver_a_usar(): void
    {
        $anterior = Producto::where('nombre', 'Salsa extra')->firstOrFail();
        $this->actingAs($this->admin())->delete("/menu/{$anterior->id}");

        $this->post('/menu', ['nombre' => 'Salsa extra', 'categoria_id' => $anterior->categoria_id, 'precio' => 4, 'disponible' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Producto::where('nombre', 'Salsa extra')->count());
    }

    public function test_volver_a_sembrar_no_repone_lo_eliminado(): void
    {
        $this->actingAs($this->admin())->delete('/menu/' . $this->idProducto('Salsa extra'));
        $this->seed(NegocioSeeder::class);

        $this->assertSame(0, Producto::where('nombre', 'Salsa extra')->count());
    }

    public function test_sin_el_modulo_de_menu_no_se_puede_eliminar(): void
    {
        $salsa = $this->idProducto('Salsa extra');
        $this->actingAs(Usuario::where('usuario', 'caja1')->firstOrFail())->delete("/menu/{$salsa}")->assertForbidden();
        $this->assertNotSoftDeleted('producto', ['id' => $salsa]);
    }
}
