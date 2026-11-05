<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\LoginSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pruebas del login. Ejecutar con:  php artisan test --filter=LoginTest
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'Rrj2026*';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LoginSeeder::class);
    }

    private function ingresar(string $usuario, string $clave = self::CLAVE)
    {
        return $this->post('/login', ['usuario' => $usuario, 'password' => $clave]);
    }

    public function test_el_invitado_es_enviado_al_login(): void
    {
        $this->get('/panel')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
    }

    public function test_el_formulario_de_login_se_muestra(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('name="usuario"', false)
            ->assertSee('type="password"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_admin_entra_y_ve_todos_los_modulos(): void
    {
        $this->ingresar('admin')->assertRedirect('/panel');
        $this->assertAuthenticated();

        $this->get('/panel')
            ->assertOk()
            ->assertSee('Usuarios y roles')
            ->assertSee('Compras de bebidas')
            ->assertSee('Platos más vendidos')
            ->assertDontSee('Nuevo pedido')->assertDontSee('Cola de cocina');
    }

    public function test_cada_rol_ve_solo_sus_modulos(): void
    {
        $this->ingresar('caja1');
        $this->get('/panel')->assertOk()
            ->assertSee('Tu trabajo está en la app móvil')->assertSee('registrar y cobrar pedidos')
            ->assertDontSee('Usuarios y roles')->assertDontSee('Compras de bebidas');

        $this->post('/logout');

        $this->ingresar('cocina1');
        $this->get('/panel')->assertOk()
            ->assertSee('Tu trabajo está en la app móvil')->assertSee('ver la cola de cocina')
            ->assertDontSee('Usuarios y roles');
    }

    public function test_contrasena_incorrecta_no_entra(): void
    {
        $this->ingresar('admin', 'mala')
            ->assertSessionHasErrors(['usuario' => 'Usuario o contraseña incorrectos.']);
        $this->assertGuest();
    }

    public function test_usuario_inexistente_da_el_mismo_mensaje(): void
    {
        $this->ingresar('noexiste', 'mala')
            ->assertSessionHasErrors(['usuario' => 'Usuario o contraseña incorrectos.']);
        $this->assertGuest();
    }

    public function test_inyeccion_sql_no_entra(): void
    {
        $this->ingresar("' OR '1'='1' -- ", 'x');
        $this->assertGuest();
        $this->ingresar("admin' --", 'x');
        $this->assertGuest();
    }

    public function test_cuenta_inactiva_no_entra(): void
    {
        Usuario::where('usuario', 'caja1')->update(['activo' => false]);

        $this->ingresar('caja1')
            ->assertSessionHasErrors(['usuario' => 'Tu cuenta está desactivada. Comunícate con el administrador.']);
        $this->assertGuest();

        // Con clave mala no se revela que la cuenta está desactivada.
        $this->ingresar('caja1', 'mala')
            ->assertSessionHasErrors(['usuario' => 'Usuario o contraseña incorrectos.']);
    }

    public function test_usuario_sin_rol_no_entra(): void
    {
        Usuario::create([
            'nombre_completo' => 'Sin Rol',
            'usuario'         => 'sinrol',
            'password'        => Hash::make('SinRol2026*'),
            'activo'          => true,
        ]);

        $this->ingresar('sinrol', 'SinRol2026*')
            ->assertSessionHasErrors(['usuario' => 'Tu usuario no tiene un rol asignado. Comunícate con el administrador.']);
        $this->assertGuest();
    }

    public function test_se_bloquea_tras_cinco_intentos_fallidos(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->ingresar('caja1', 'incorrecta' . $i);
        }

        // Incluso con la clave correcta queda bloqueado.
        $this->ingresar('caja1')
            ->assertSessionHasErrors(['usuario' => 'Demasiados intentos fallidos. Vuelve a intentar en 15 minutos.']);
        $this->assertGuest();
    }

    public function test_las_claves_se_guardan_con_hash(): void
    {
        $admin = Usuario::where('usuario', 'admin')->first();

        $this->assertNotEquals(self::CLAVE, $admin->password);
        $this->assertTrue(Hash::check(self::CLAVE, $admin->password));
    }

    public function test_cerrar_sesion(): void
    {
        $this->ingresar('admin');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/panel')->assertRedirect('/login');
    }

    public function test_hay_tres_roles_cargados(): void
    {
        $this->assertSame(3, Rol::count());
    }
}
