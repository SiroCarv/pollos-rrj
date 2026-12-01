<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Usuario;
use App\Models\ZonaDelivery;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * Historial de pedidos del panel (SCRUM-28) con el resumen de lo cobrado y el detalle de cada pedido (SCRUM-57).
 * Ejecutar con:  php artisan test --filter=HistorialTest
 */
class HistorialTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(now()->setTime(20, 45));
        $this->abrirCaja();
    }

    private function propietaria(): static
    {
        return $this->actingAs(Usuario::where('usuario', 'admin')->first(), 'web');
    }

    public function test_lista_los_pedidos_del_dia_con_el_resumen_y_filtra_por_canal_y_metodo(): void
    {
        $this->apiComo('caja1');
        $efectivo = $this->pedidoDelMockup();                                                       // WhatsApp, 67 en efectivo
        $qr = $this->pedidoDelMockup(['metodo_pago' => 'qr', 'tipo_pedido' => 'telefono']);         // 67 por QR

        $this->propietaria()->get('/historial')->assertOk()
            ->assertViewHas('resumen', fn ($r) => [(int) $r->pedidos, (float) $r->total, (float) $r->efectivo, (float) $r->qr] === [2, 134.0, 67.0, 67.0])
            ->assertViewHas('pedidos', fn ($p) => $p->pluck('id')->all() === [$qr->id, $efectivo->id]);

        $this->get('/historial?metodo=qr')->assertViewHas('pedidos', fn ($p) => $p->pluck('id')->all() === [$qr->id]);
        $this->get('/historial?canal=whatsapp')->assertViewHas('pedidos', fn ($p) => $p->pluck('id')->all() === [$efectivo->id]);
        $this->get('/historial?desde=' . now()->subDays(3)->toDateString() . '&hasta=' . now()->subDay()->toDateString())
            ->assertSee('No hay pedidos con esos filtros');
        $this->get('/historial?desde=ayer&metodo=cheque')->assertOk()->assertSee('no es válida')->assertSee('no existe');
    }

    public function test_un_pedido_anulado_se_lista_pero_no_suma(): void
    {
        $this->apiComo('caja1');
        $vendido = $this->pedidoDelMockup();
        $anulado = $this->pedidoDelMockup();
        $anulado->update(['estado' => 'anulado']);

        $this->propietaria()->get('/historial')
            ->assertViewHas('resumen', fn ($r) => [(int) $r->pedidos, (float) $r->total, (float) $r->efectivo] === [1, 67.0, 67.0])
            ->assertViewHas('pedidos', fn ($p) => $p->pluck('id')->all() === [$anulado->id, $vendido->id]);
    }

    public function test_pagina_de_7_en_7(): void
    {
        $this->apiComo('caja1');
        for ($i = 0; $i < 8; $i++) {
            $this->pedidoDelMockup();
        }

        $this->propietaria()->get('/historial')->assertSee('Mostrando 7 de 8 pedidos · Página 1 de 2');
        $this->get('/historial?page=2')->assertSee('Mostrando 1 de 8 pedidos · Página 2 de 2');
    }

    public function test_el_detalle_muestra_productos_delivery_cobro_y_caja(): void
    {
        $pedido = $this->apiComo('caja1')->pedidoDelMockup(['billetes' => [5000 => 1, 2000 => 1]]);

        $this->propietaria()->get("/historial/{$pedido->id}")->assertOk()
            ->assertSee('Pedido N° ' . $pedido->id)->assertSee('barrio Viana')->assertSee('WhatsApp')
            ->assertSee('efectivo (recibido Bs 70, cambio Bs 3)')->assertSee('1 de Bs 50 y 1 de Bs 20')
            ->assertSee('Salchipapa')->assertSee('Salsa extra')->assertSee('Tarifa de moto (Viana)')->assertSee('Recargo de lluvia')
            ->assertSee('Cajera de Prueba')->assertSee('N° ' . $pedido->arqueo_caja_id)->assertSee('Bs 67');
    }

    public function test_el_detalle_de_un_pago_mixto_muestra_cuanto_fue_en_cada_medio(): void
    {
        $pedido = $this->apiComo('caja1')->pedidoDelMockup(['metodo_pago' => 'mixto', 'monto_efectivo' => 20, 'billetes' => null,
            'zona_id' => ZonaDelivery::where('nombre', 'Viana')->value('id')]);

        $this->propietaria()->get("/historial/{$pedido->id}")->assertSee('mixto (efectivo Bs 20, QR Bs 47)');
    }

    public function test_el_reporte_de_platos_lleva_a_los_pedidos_del_dia(): void
    {
        $hoy = now()->toDateString();

        $this->propietaria()->get('/reportes/platos')->assertSee("historial?desde={$hoy}&amp;hasta={$hoy}", false);
    }

    public function test_solo_la_propietaria_ve_el_historial(): void
    {
        $pedido = $this->apiComo('caja1')->pedidoDelMockup();

        $this->actingAs(Usuario::where('usuario', 'caja1')->first(), 'web');
        $this->get('/historial')->assertForbidden();
        $this->get("/historial/{$pedido->id}")->assertForbidden();
    }

    public function test_un_rol_creado_con_reportes_no_ve_el_historial_ni_sus_enlaces(): void
    {
        $pedido = $this->apiComo('caja1')->pedidoDelMockup();
        $rol = Rol::create(['nombre' => 'Ayudante']);
        $rol->guardarModulos(['reportes']);
        $usuario = Usuario::where('usuario', 'caja1')->first();
        $usuario->roles()->sync([$rol->id]);

        $this->actingAs($usuario->fresh(), 'web');
        $this->get('/historial')->assertForbidden();
        $this->get("/historial/{$pedido->id}")->assertForbidden();
        foreach (['/resumen', '/reportes/platos', '/reportes/semanal'] as $ruta) {
            $this->get($ruta)->assertOk()->assertDontSee('href="' . url('/historial'), false);
        }
    }
}
