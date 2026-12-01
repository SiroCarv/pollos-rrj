<?php

namespace Tests\Feature;

use App\Mail\EnlaceRecuperacion;
use App\Models\SolicitudRecuperacion;
use App\Models\TokenAcceso;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\ConPedidos;
use Tests\TestCase;

/**
 * Recuperar contraseña (SCRUM-39, CU-17).
 * Ejecutar con:  php artisan test --filter=RecuperarClaveTest
 */
class RecuperarClaveTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    private const CORREO = 'rosa.duena@example.com';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        config(['app.url' => 'https://pollosrrj.test']);
    }

    private function usuario(string $u): Usuario
    {
        return Usuario::where('usuario', $u)->firstOrFail();
    }

    /** Pide el enlace como propietaria y devuelve el token que viaja en el correo. */
    private function pedirEnlace(): string
    {
        $this->usuario('admin')->update(['email' => self::CORREO]);
        $this->post('/recuperar', ['usuario' => 'admin'])->assertRedirect('/recuperar/correo');

        $enlace = Mail::sent(EnlaceRecuperacion::class)->last()->enlace;
        $this->assertStringStartsWith('https://pollosrrj.test/restablecer/', $enlace);

        return basename($enlace);
    }

    // ---------- Cuentas antiguas sin correo ----------

    public function test_el_personal_deja_una_sola_solicitud_a_la_propietaria(): void
    {
        $this->get('/recuperar')->assertOk()->assertSee('Escribe tu usuario');
        $this->post('/recuperar', ['usuario' => 'caja1'])->assertRedirect('/recuperar/solicitud');
        $this->post('/recuperar', ['usuario' => 'caja1']);
        $this->get('/recuperar/solicitud')->assertSee('La propietaria la recibió');

        $this->assertSame(1, SolicitudRecuperacion::count());
        Mail::assertNothingSent();

        $this->actingAs($this->usuario('admin'))->get('/usuarios')->assertOk()
            ->assertSee('pidió recuperar clave')->assertSee('Restablecer contraseña');
    }

    public function test_la_propietaria_da_una_clave_temporal_que_obliga_a_cambiarla(): void
    {
        $caja = $this->usuario('caja1');
        TokenAcceso::emitir($caja, 'celular viejo');
        $this->post('/recuperar', ['usuario' => 'caja1']);

        $this->actingAs($this->usuario('admin'))->post("/usuarios/{$caja->id}/restablecer")->assertSessionHas('clave_temporal');
        $temporal = session('clave_temporal')['clave'];
        $this->assertMatchesRegularExpression('/^[a-z2-9]{10}$/', $temporal);

        $caja->refresh();
        $this->assertTrue($caja->debe_cambiar_password);
        $this->assertTrue(Hash::check($temporal, $caja->password));
        $this->assertTrue(SolicitudRecuperacion::sole()->atendida);
        $this->assertSame(0, TokenAcceso::count());       // las sesiones anteriores se cierran

        // Sin solicitud pendiente no se puede restablecer otra vez.
        $this->post("/usuarios/{$caja->id}/restablecer")->assertSessionHasErrors('usuario');

        $this->post('/logout');
        $this->post('/login', ['usuario' => 'caja1', 'password' => $temporal])->assertRedirect('/panel');
        $this->get('/panel')->assertRedirect('/cambiar-clave');
        $this->get('/caja')->assertRedirect('/cambiar-clave');
        $this->get('/cambiar-clave')->assertOk()->assertSee('Contraseña temporal');

        $this->post('/cambiar-clave', ['password_actual' => 'otra', 'password' => 'MiClave2026', 'password_confirmation' => 'MiClave2026'])
            ->assertSessionHasErrors('password_actual');
        $this->post('/cambiar-clave', ['password_actual' => $temporal, 'password' => $temporal, 'password_confirmation' => $temporal])
            ->assertSessionHasErrors('password');
        $this->post('/cambiar-clave', ['password_actual' => $temporal, 'password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors('password');
        $this->post('/cambiar-clave', ['password_actual' => $temporal, 'password' => 'MiClave2026', 'password_confirmation' => 'MiClave2026'])
            ->assertRedirect('/panel');

        $this->get('/panel')->assertOk();
        $this->assertFalse($caja->refresh()->debe_cambiar_password);
    }

    public function test_en_la_app_la_clave_temporal_bloquea_hasta_cambiarla(): void
    {
        $caja = $this->usuario('caja1');
        $this->postJson('/api/recuperar', ['usuario' => 'caja1'])->assertOk()->assertJson(['tipo' => 'solicitud']);
        $this->actingAs($this->usuario('admin'))->post("/usuarios/{$caja->id}/restablecer");
        $temporal = session('clave_temporal')['clave'];
        $this->post('/logout');
        $this->app['auth']->forgetGuards();

        $login = $this->postJson('/api/login', ['usuario' => 'caja1', 'password' => $temporal])->assertOk();
        $this->assertTrue($login->json('usuario.debe_cambiar_password'));
        $this->withToken($login->json('token'));

        $this->getJson('/api/menu')->assertForbidden()->assertJson(['codigo' => 'cambiar_clave']);
        $this->getJson('/api/yo')->assertOk();
        $this->postJson('/api/cambiar-clave', ['password_actual' => $temporal, 'password' => 'MiClave2026', 'password_confirmation' => 'MiClave2026'])
            ->assertOk()->assertJson(['debe_cambiar_password' => false]);
        $this->getJson('/api/menu')->assertOk();          // el mismo celular sigue con su sesión
    }

    // ---------- Propietaria ----------

    public function test_la_propietaria_recibe_un_enlace_de_un_solo_uso(): void
    {
        $token = $this->pedirEnlace();

        Mail::assertSent(EnlaceRecuperacion::class, fn ($m) => $m->hasTo(self::CORREO));
        $this->get('/recuperar/correo')->assertSee('r•••@example.com')->assertSee('60 minutos');
        $this->assertNotSame($token, DB::table('password_reset_tokens')->value('token'));     // se guarda el hash

        $this->get("/restablecer/$token")->assertOk()->assertSee('Elige una nueva');
        $this->post("/restablecer/$token", ['password' => 'NuevaClave1', 'password_confirmation' => 'otra'])->assertSessionHasErrors('password');
        $this->post("/restablecer/$token", ['password' => 'NuevaClave1', 'password_confirmation' => 'NuevaClave1'])->assertRedirect('/login');
        $this->assertTrue(Hash::check('NuevaClave1', $this->usuario('admin')->password));

        // Ya se usó.
        $this->get("/restablecer/$token")->assertOk()->assertSee('ya no sirve')->assertSee('Pedir otro enlace');
        $this->post("/restablecer/$token", ['password' => 'OtraClave1', 'password_confirmation' => 'OtraClave1'])->assertSee('ya no sirve');
        $this->assertTrue(Hash::check('NuevaClave1', $this->usuario('admin')->password));
    }

    public function test_el_enlace_vence_a_los_60_minutos(): void
    {
        $token = $this->pedirEnlace();

        $this->travel(59)->minutes();
        $this->get("/restablecer/$token")->assertSee('Elige una nueva');
        $this->travel(2)->minutes();
        $this->get("/restablecer/$token")->assertSee('ya no sirve');
        $this->post("/restablecer/$token", ['password' => 'NuevaClave1', 'password_confirmation' => 'NuevaClave1'])->assertSee('ya no sirve');
        $this->assertFalse(Hash::check('NuevaClave1', $this->usuario('admin')->password));
    }

    public function test_al_pedir_otro_enlace_el_anterior_deja_de_servir(): void
    {
        $primero = $this->pedirEnlace();
        $segundo = $this->pedirEnlace();

        $this->get("/restablecer/$primero")->assertSee('ya no sirve');
        $this->get("/restablecer/$segundo")->assertSee('Elige una nueva');
    }

    public function test_sin_correo_registrado_se_avisa(): void
    {
        $this->post('/recuperar', ['usuario' => 'admin'])->assertSessionHasErrors('usuario');
        Mail::assertNothingSent();
    }

    public function test_la_propietaria_registra_su_correo_con_su_contrasena(): void
    {
        $this->actingAs($this->usuario('admin'));
        $this->get('/usuarios')->assertSee('Mi correo para recuperar la contraseña')->assertSee('Todavía no registraste un correo');

        $this->post('/usuarios/mi-correo', ['email' => self::CORREO, 'password_actual' => 'mala'])->assertSessionHasErrors('password_actual');
        $this->assertNull($this->usuario('admin')->email);

        $this->post('/usuarios/mi-correo', ['email' => self::CORREO, 'password_actual' => self::CLAVE])->assertSessionHas('ok');
        $this->assertSame(self::CORREO, $this->usuario('admin')->email);

        // Con el correo ya registrado, el formulario deja de mostrarse.
        $this->actingAs($this->usuario('admin'))->get('/usuarios')->assertDontSee('Mi correo para recuperar la contraseña');
    }

    // ---------- Quien registró su correo ----------

    public function test_el_personal_con_correo_recibe_el_enlace_y_entra_con_su_usuario(): void
    {
        $this->post('/registro', [
            'nombre_completo' => 'María Rojas', 'usuario' => 'mrojas', 'email' => 'maria@example.com',
            'password' => 'Clave2026*', 'password_confirmation' => 'Clave2026*', 'rol' => 'Cajera',
        ])->assertRedirect('/registro/enviado');
        $maria = $this->usuario('mrojas');
        $this->actingAs($this->usuario('admin'))->post("/usuarios/{$maria->id}/aprobar");
        $this->post('/logout');

        $this->post('/recuperar', ['usuario' => 'mrojas'])->assertRedirect('/recuperar/correo');
        Mail::assertSent(EnlaceRecuperacion::class, fn ($m) => $m->hasTo('maria@example.com'));
        $this->assertSame(0, SolicitudRecuperacion::count());

        $token = basename(Mail::sent(EnlaceRecuperacion::class)->last()->enlace);
        $this->post("/restablecer/$token", ['password' => 'NuevaClave1', 'password_confirmation' => 'NuevaClave1'])->assertRedirect('/login');

        // Se sigue entrando con usuario y contraseña.
        $this->post('/login', ['usuario' => 'mrojas', 'password' => 'NuevaClave1'])->assertRedirect('/panel');
    }

    public function test_la_cuenta_de_la_propietaria_se_crea_con_su_correo(): void
    {
        config(['pollos.correo_propietaria' => self::CORREO]);
        $this->seed(\Database\Seeders\LoginSeeder::class);
        $this->assertSame(self::CORREO, $this->usuario('admin')->email);

        // Si ella lo cambia desde el panel, volver a sembrar no lo pisa.
        $this->usuario('admin')->update(['email' => 'otro@example.com']);
        $this->seed(\Database\Seeders\LoginSeeder::class);
        $this->assertSame('otro@example.com', $this->usuario('admin')->email);
    }

    public function test_la_propietaria_corrige_un_correo_mal_escrito(): void
    {
        $this->usuario('caja1')->update(['email' => 'caja@gmial.com']);
        $this->post('/recuperar', ['usuario' => 'caja1']);
        $viejo = basename(Mail::sent(EnlaceRecuperacion::class)->last()->enlace);
        $caja = $this->usuario('caja1');

        $this->actingAs($this->usuario('admin'));
        $this->get('/usuarios')->assertOk()->assertSee('caja@gmial.com');
        $this->post("/usuarios/{$caja->id}/correo", ['correo' => 'sin-arroba'])->assertSessionHasErrors('correo');
        $this->post("/usuarios/{$caja->id}/correo", ['correo' => 'caja@gmail.com'])->assertSessionHas('ok');
        $this->assertSame('caja@gmail.com', $this->usuario('caja1')->email);

        // También agrega el de una cuenta que no tenía, sin repetirlo.
        $cocina = $this->usuario('cocina1');
        $this->post("/usuarios/{$cocina->id}/correo", ['correo' => 'caja@gmail.com'])->assertSessionHasErrors('correo');
        $this->post("/usuarios/{$cocina->id}/correo", ['correo' => 'cocina@gmail.com'])->assertSessionHas('ok');

        // El enlace enviado al correo equivocado ya no sirve.
        $this->post('/logout');
        $this->get("/restablecer/$viejo")->assertSee('ya no sirve');
    }

    public function test_solo_la_propietaria_corrige_correos_y_el_suyo_pide_contrasena(): void
    {
        $cocina = $this->usuario('cocina1');
        $this->actingAs($this->usuario('caja1'))->post("/usuarios/{$cocina->id}/correo", ['correo' => 'otro@gmail.com'])->assertForbidden();
        $this->assertNull($cocina->refresh()->email);

        $admin = $this->usuario('admin');
        $this->actingAs($admin)->post("/usuarios/{$admin->id}/correo", ['correo' => 'otro@gmail.com'])->assertSessionHasErrors('correo');
        $this->assertNull($admin->refresh()->email);
    }

    // ---------- Casos que se rechazan ----------

    public function test_usuario_inexistente_o_sin_aprobar_se_indica(): void
    {
        $this->post('/recuperar', ['usuario' => 'nadie'])->assertSessionHasErrors('usuario');
        $this->assertStringContainsString('No existe', session('errors')->first('usuario'));
        $this->postJson('/api/recuperar', ['usuario' => 'nadie'])->assertStatus(422)->assertJsonValidationErrors('usuario');

        $this->usuario('cocina1')->update(['estado' => Usuario::PENDIENTE, 'activo' => false]);
        $this->post('/recuperar', ['usuario' => 'cocina1'])->assertSessionHasErrors('usuario');

        $this->assertSame(0, SolicitudRecuperacion::count());
    }

    public function test_solo_la_propietaria_restablece_claves(): void
    {
        $this->post('/recuperar', ['usuario' => 'cocina1']);
        $cocina = $this->usuario('cocina1');

        $this->actingAs($this->usuario('caja1'))->post("/usuarios/{$cocina->id}/restablecer")->assertForbidden();
        $this->assertFalse($cocina->refresh()->debe_cambiar_password);
    }
}
