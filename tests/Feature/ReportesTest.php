<?php

namespace Tests\Feature;

use App\Models\CompraProveedor;
use App\Models\Pedido;
use App\Models\Proveedor;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * Compras de bebidas (SCRUM-21), platos más vendidos (SCRUM-22) y horas de mayor demanda (SCRUM-33).
 * Ejecutar con:  php artisan test --filter=ReportesTest
 */
class ReportesTest extends TestCase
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

    /** Abre una caja a las 18:00 del 05/11/2026 y registra un pedido a cada hora indicada ("20:15"). */
    private function jornada(string $fecha, array $horas): void
    {
        $this->travelTo(Carbon::parse("$fecha 18:00"));
        $caja = $this->abrirCaja();
        $this->apiComo('caja1');

        foreach ($horas as $hora) {
            $momento = Carbon::parse("$fecha $hora");
            if ($momento->hour < 6) {
                $momento->addDay();      // pasada la medianoche sigue siendo la misma jornada
            }
            $this->travelTo($momento);
            $this->pedidoDelMockup();
        }

        $caja->update(['estado' => 'cerrada']);
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
    }

    // ---------- SCRUM-21: compras de bebidas ----------

    public function test_la_compra_se_guarda_en_la_fecha_de_trabajo(): void
    {
        $this->travelTo(Carbon::parse('2026-11-06 01:30'));       // madrugada: todavía es la jornada del 05/11

        $this->comoWeb('admin')->get('/compras')->assertOk()
            ->assertSee('Registrar compra')->assertSee('05/11/2026')->assertSee('Distribuidora de bebidas');

        $this->post('/compras', ['proveedor' => 'Distribuidora de bebidas', 'producto' => '  Coca-Cola   2 L ', 'cantidad' => 12, 'monto' => '120'])
            ->assertRedirect('/compras')->assertSessionHas('ok');

        $compra = CompraProveedor::sole();
        $this->assertSame('2026-11-05', $compra->fecha_trabajo->toDateString());
        $this->assertSame('Coca-Cola 2 L', $compra->producto_descripcion);
        $this->assertSame(12, $compra->cantidad);
        $this->assertSame('120.00', $compra->total);
        $this->assertSame('10.00', $compra->precio_unitario);

        $this->get('/compras')->assertSee('Coca-Cola 2 L')->assertSee('Total de compras del 05/11/2026')->assertSee('Bs 120');

        // El mismo proveedor no se duplica.
        $this->post('/compras', ['proveedor' => 'Distribuidora de bebidas', 'producto' => 'Agua 1 L', 'cantidad' => 12, 'monto' => 60]);
        $this->assertSame(1, Proveedor::count());
    }

    public function test_con_la_caja_abierta_la_compra_toma_la_fecha_de_esa_caja(): void
    {
        $this->travelTo(Carbon::parse('2026-11-05 22:00'));
        $this->abrirCaja();
        $this->travelTo(Carbon::parse('2026-11-06 09:00'));       // la caja quedó abierta

        $this->comoWeb('admin')->post('/compras', ['proveedor' => 'X', 'producto' => 'Fanta 2 L', 'cantidad' => 6, 'monto' => 54]);

        $this->assertSame('2026-11-05', CompraProveedor::sole()->fecha_trabajo->toDateString());
    }

    public function test_la_compra_exige_producto_cantidad_y_monto(): void
    {
        $this->comoWeb('admin')->post('/compras', ['proveedor' => 'X', 'producto' => '', 'cantidad' => 0, 'monto' => -5])
            ->assertSessionHasErrors(['producto', 'cantidad', 'monto']);

        $this->assertSame(0, CompraProveedor::count());
    }

    // ---------- SCRUM-22: platos más vendidos ----------

    public function test_el_reporte_suma_lo_vendido_por_fecha_de_trabajo(): void
    {
        // El pedido de los mockups lleva 2 pollos y 1 salchipapa.
        $this->jornada('2026-11-04', ['20:00']);
        $this->jornada('2026-11-05', ['19:00', '23:50', '00:20']);

        $r = $this->comoWeb('admin')->get('/reportes/platos?desde=2026-11-03&hasta=2026-11-05')->assertOk();

        $dias = $r->viewData('dias');
        $this->assertSame(['Pollo' => 0, 'Salchipapa' => 0, 'Hamburguesa' => 0], $dias['2026-11-03']);
        $this->assertSame(['Pollo' => 2, 'Salchipapa' => 1, 'Hamburguesa' => 0], $dias['2026-11-04']);
        $this->assertSame(['Pollo' => 6, 'Salchipapa' => 3, 'Hamburguesa' => 0], $dias['2026-11-05']);   // incluye el de las 00:20
        $this->assertSame(['Pollo' => 8, 'Salchipapa' => 4, 'Hamburguesa' => 0], $r->viewData('totales'));

        $r->assertSee('Total del rango')->assertSee('04/11/2026')->assertSee('05/11/2026 (hoy)');
    }

    public function test_sin_rango_se_muestran_los_ultimos_siete_dias(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00'));

        $r = $this->comoWeb('admin')->get('/reportes/platos')->assertOk();

        $this->assertSame('2026-11-21', $r->viewData('desde')->toDateString());
        $this->assertSame('2026-11-27', $r->viewData('hasta')->toDateString());
        $this->assertCount(7, $r->viewData('dias'));
    }

    public function test_un_rango_imposible_se_avisa(): void
    {
        $this->comoWeb('admin')->get('/reportes/platos?desde=2026-11-05&hasta=2026-11-01')->assertOk()
            ->assertSee('no puede ser posterior');
        $this->get('/reportes/horas?desde=2025-01-01&hasta=2026-11-01')->assertOk()->assertSee('hasta 3 meses');
        $this->get('/reportes/horas?desde=ayer')->assertOk()->assertSee('no es válida');
    }

    // ---------- SCRUM-33: horas de mayor demanda ----------

    public function test_cuenta_los_pedidos_por_hora_en_el_orden_de_la_jornada(): void
    {
        $this->jornada('2026-11-04', ['18:10', '20:00', '20:30']);
        $this->jornada('2026-11-05', ['20:45', '00:15']);

        $r = $this->comoWeb('admin')->get('/reportes/horas?desde=2026-11-04&hasta=2026-11-05')->assertOk();

        $this->assertSame([18 => 1, 19 => 0, 20 => 3, 21 => 0, 22 => 0, 23 => 0, 0 => 1], $r->viewData('horas')->all());
        $r->assertSee('Hora de mayor demanda: 20:00 a 21:00')->assertSee('con 3 pedidos');

        // Fuera del rango no se cuenta.
        $r = $this->get('/reportes/horas?desde=2026-11-04&hasta=2026-11-04')->assertOk();
        $this->assertSame([18 => 1, 19 => 0, 20 => 2], $r->viewData('horas')->all());
        $this->assertSame(5, Pedido::count());
    }

    public function test_sin_pedidos_lo_dice(): void
    {
        $this->comoWeb('admin')->get('/reportes/horas')->assertOk()->assertSee('No hay pedidos en ese rango');
    }

    // ---------- Permisos ----------

    public function test_compras_y_reportes_son_solo_de_la_propietaria(): void
    {
        foreach (['caja1', 'cocina1'] as $u) {
            $this->comoWeb($u);
            foreach (['/compras', '/reportes/platos', '/reportes/horas'] as $ruta) {
                $this->get($ruta)->assertForbidden();
            }
            $this->post('/compras', ['proveedor' => 'X', 'producto' => 'Y', 'cantidad' => 1, 'monto' => 1])->assertForbidden();
        }
        $this->assertSame(0, CompraProveedor::count());
    }
}
