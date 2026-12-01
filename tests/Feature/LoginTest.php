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
            ->assertSee('Menú y tarifas')->assertSee('Resumen del día')->assertSee('Historial de cajas')->assertSee('Reporte semanal')
            ->assertSee('Compras de bebidas')->assertSee('Platos más vendidos')->assertSee('Horas de mayor demanda')
            ->assertDontSee('Nuevo pedido')->assertDontSee('Cola de cocina');
    }

    public function test_cada_rol_ve_solo_sus_modulos(): void
    {
        $this->ingresar('caja1');
        $this->get('/panel')->assertOk()
            ->assertSee('Abrir la caja')->assertSee('se hacen desde la app')
            ->assertDontSee('Usuarios y roles')->assertDontSee('Menú y tarifas');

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

    public function test_el_login_ofrece_crear_usuario_y_recuperar_contrasena(): void
    {
        $this->get('/login')->assertOk()->assertSee('Crear usuario')->assertSee('Olvidé mi contraseña');
    }

    public function test_crear_usuario_desde_la_web_queda_pendiente_y_no_entra_hasta_ser_aprobado(): void
    {
        $this->get('/registro')->assertOk()->assertSee('Rol solicitado')->assertSee('name="email"', false)->assertSee('Cajera')->assertSee('Cocina')->assertDontSee('>Propietaria<', false);

        $this->post('/registro', [
            'nombre_completo' => 'María Rojas', 'usuario' => 'mrojas', 'email' => 'mrojas@example.com', 'password' => 'Clave2026*', 'password_confirmation' => 'Clave2026*', 'rol' => 'Cajera',
        ])->assertRedirect('/registro/enviado');
        $this->get('/registro/enviado')->assertOk()->assertSee('Solicitud');
        $this->get('/registro/enviado')->assertRedirect('/login');   // solo se ve una vez

        $u = Usuario::where('usuario', 'mrojas')->firstOrFail();
        $this->assertEquals('pendiente', $u->estado);
        $this->assertFalse($u->activo);
        $this->assertEquals(0, $u->roles()->count());
        $this->assertEquals('Cajera', $u->rolSolicitado->nombre);
        $this->assertEquals('mrojas@example.com', $u->email);
        $this->assertTrue(Hash::check('Clave2026*', $u->password));

        $this->ingresar('mrojas', 'Clave2026*')->assertSessionHasErrors('usuario');
        $this->assertGuest();
        // Con clave mala no se revela que la cuenta existe ni que está pendiente.
        $this->ingresar('mrojas', 'mala')->assertSessionHasErrors(['usuario' => 'Usuario o contraseña incorrectos.']);
    }

    public function test_el_registro_valida_los_datos(): void
    {
        $base = ['nombre_completo' => 'María Rojas', 'usuario' => 'mrojas', 'email' => 'mrojas@example.com', 'password' => 'Clave2026*', 'password_confirmation' => 'Clave2026*', 'rol' => 'Cocina'];

        $this->post('/registro', array_merge($base, ['usuario' => 'admin']))->assertSessionHasErrors('usuario');            // ya existe
        $this->post('/registro', array_merge($base, ['password_confirmation' => 'otra']))->assertSessionHasErrors('password');
        $this->post('/registro', array_merge($base, ['password' => 'corta', 'password_confirmation' => 'corta']))->assertSessionHasErrors('password');
        $this->post('/registro', array_merge($base, ['rol' => 'Propietaria']))->assertSessionHasErrors('rol');              // no se auto-asigna
        $this->post('/registro', array_merge($base, ['usuario' => 'con espacio']))->assertSessionHasErrors('usuario');
        $this->post('/registro', array_merge($base, ['nombre_completo' => '']))->assertSessionHasErrors('nombre_completo');
        $this->post('/registro', array_merge($base, ['email' => '']))->assertSessionHasErrors('email');
        $this->post('/registro', array_merge($base, ['email' => 'sin-arroba']))->assertSessionHasErrors('email');
        Usuario::where('usuario', 'admin')->update(['email' => 'duena@example.com']);
        $this->post('/registro', array_merge($base, ['email' => 'duena@example.com']))->assertSessionHasErrors(['email' => 'Ese correo ya lo usa otra cuenta.']);
        $this->assertDatabaseMissing('usuario', ['usuario' => 'mrojas']);
    }

    public function test_cuenta_aprobada_entra_y_la_rechazada_no(): void
    {
        $base = ['nombre_completo' => 'María Rojas', 'password' => 'Clave2026*', 'password_confirmation' => 'Clave2026*', 'rol' => 'Cocina'];
        $this->post('/registro', array_merge($base, ['usuario' => 'mrojas', 'email' => 'mrojas@example.com']));
        $this->post('/registro', array_merge($base, ['usuario' => 'jperez', 'email' => 'jperez@example.com']));

        $aprobada = Usuario::where('usuario', 'mrojas')->first();
        $aprobada->update(['estado' => 'activo', 'activo' => true]);
        $aprobada->roles()->sync([Rol::where('nombre', 'Cocina')->value('id')]);
        Usuario::where('usuario', 'jperez')->update(['estado' => 'rechazado']);

        $this->ingresar('jperez', 'Clave2026*')->assertSessionHasErrors(['usuario' => 'Tu solicitud de acceso fue rechazada. Comunícate con la propietaria.']);
        $this->assertGuest();
        $this->ingresar('mrojas', 'Clave2026*')->assertRedirect('/panel');
        $this->assertAuthenticated();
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
