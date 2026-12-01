<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\TokenAcceso;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * La propietaria elimina usuarios desde "Usuarios y roles".
 * Ejecutar con:  php artisan test --filter=EliminarUsuarioTest
 */
class EliminarUsuarioTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function usuario(string $login): Usuario
    {
        return Usuario::where('usuario', $login)->firstOrFail();
    }

    private function eliminar(Usuario $usuario)
    {
        return $this->actingAs($this->usuario('admin'))->from('/usuarios')->delete("/usuarios/{$usuario->id}");
    }

    public function test_sin_historial_se_borra_y_libera_el_usuario_y_el_correo(): void
    {
        $cocina = $this->usuario('cocina1');
        $cocina->update(['email' => 'cocina@example.com']);

        $this->actingAs($this->usuario('admin'))->get('/usuarios')->assertSee('¿Eliminar la cuenta de cocina1?', false);
        $this->eliminar($cocina)->assertRedirect('/usuarios')->assertSessionHas('ok', 'Cuenta de cocina1 eliminada.');

        $this->assertDatabaseMissing('usuario', ['id' => $cocina->id]);
        $this->assertDatabaseMissing('usuario_rol', ['usuario_id' => $cocina->id]);
    }

    public function test_con_historial_no_se_pierde_nada_pero_ya_no_puede_entrar(): void
    {
        $this->abrirCaja();                                   // la abre caja1
        $caja = $this->usuario('caja1');
        $caja->update(['email' => 'caja@example.com']);
        TokenAcceso::emitir($caja, 'celular');

        $this->eliminar($caja)->assertSessionHas('ok');

        $quedo = $this->usuario('caja1');
        $this->assertNotNull($quedo->eliminado_en);
        $this->assertFalse($quedo->activo);
        $this->assertNull($quedo->email);
        $this->assertSame(0, $quedo->roles()->count());
        $this->assertSame(0, TokenAcceso::where('usuario_id', $quedo->id)->count());
        $this->assertDatabaseHas('arqueo_caja', ['usuario_id' => $quedo->id]);

        // Deja de aparecer, su historial de cajas sigue con su nombre y no se le pueden volver a dar roles.
        $this->get('/usuarios')->assertDontSee('Asignar roles al usuario: caja1');
        $this->get('/cajas')->assertSee('caja1');
        $this->post("/usuarios/{$quedo->id}/roles", ['roles' => [Rol::where('nombre', 'Cajera')->value('id')]])->assertNotFound();

        // La sesión web que tenía abierta se cierra, y no vuelve a ingresar por la web ni por la app.
        $this->actingAs($quedo)->get('/panel')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['usuario' => 'caja1', 'password' => self::CLAVE])->assertSessionHasErrors();
        $this->assertGuest();
        $this->postJson('/api/login', ['usuario' => 'caja1', 'password' => self::CLAVE, 'dispositivo' => 'x'])->assertUnauthorized();
        $this->post('/recuperar', ['usuario' => 'caja1'])->assertSessionHasErrors('usuario');
    }

    public function test_la_propietaria_no_se_elimina_a_si_misma(): void
    {
        $admin = $this->usuario('admin');
        $this->eliminar($admin)->assertSessionHasErrors('usuario');
        $this->assertNull($this->usuario('admin')->eliminado_en);
        $this->actingAs($admin)->get('/usuarios')->assertDontSee('¿Eliminar la cuenta de admin?', false);
    }

    public function test_solo_la_propietaria_puede_eliminar(): void
    {
        $cocina = $this->usuario('cocina1');
        $this->actingAs($this->usuario('caja1'))->delete("/usuarios/{$cocina->id}")->assertForbidden();
        $this->assertDatabaseHas('usuario', ['id' => $cocina->id]);
    }

    public function test_un_rol_creado_se_puede_eliminar_despues_de_eliminar_a_su_usuario(): void
    {
        $rol = Rol::create(['nombre' => 'Ayudante', 'es_base' => false]);
        $rol->guardarModulos(['cocina']);
        $ana = Usuario::create(['nombre_completo' => 'Ana Flores', 'usuario' => 'aflores', 'password' => Hash::make(self::CLAVE), 'activo' => true, 'estado' => Usuario::ACTIVO]);
        $ana->roles()->sync([$rol->id]);

        $this->actingAs($this->usuario('admin'))->delete("/roles/{$rol->id}")->assertSessionHasErrors('rol');
        $this->eliminar($ana);
        $this->delete("/roles/{$rol->id}")->assertSessionHas('ok');
        $this->assertDatabaseMissing('rol', ['id' => $rol->id]);
    }
}
