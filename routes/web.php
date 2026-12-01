<?php

use App\Http\Controllers\Auth\ClaveController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperacionController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\HistorialCajaController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ResumenController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\ZonaController;
use Illuminate\Support\Facades\Route;

/*
| Panel web (Blade + sesión). Solo contiene lo que piden las historias de los Sprints 1 a 5:
|   - acceso: iniciar sesión (SCRUM-24, SCRUM-26), crear usuario con aprobación (SCRUM-38) y recuperar contraseña (SCRUM-39)
|   - Usuarios y roles: crear cuentas (SCRUM-54), roles con módulos (SCRUM-37, SCRUM-49) y aprobación (SCRUM-38)
|   - Menú y tarifas: ítems y precios (SCRUM-35, SCRUM-55) y zonas de delivery (SCRUM-40, SCRUM-50)
|   - Caja: apertura (SCRUM-41) e historial de cajas (SCRUM-44)
|   - Compras de bebidas (SCRUM-21) y reportes (SCRUM-22, SCRUM-33, SCRUM-45)
|   - Resumen del día (SCRUM-27) e historial de pedidos con su detalle (SCRUM-28, SCRUM-57)
| Los pedidos, el cobro, la cocina y el cierre de caja se usan desde la app Kotlin (routes/api.php).
*/

Route::get('/', [PanelController::class, 'inicio'])->name('inicio');

// Acceso
Route::get('/login', [LoginController::class, 'mostrar'])->name('login');
Route::post('/login', [LoginController::class, 'entrar'])->name('login.entrar');

// Crear usuario (queda pendiente hasta que la propietaria lo apruebe)
Route::get('/registro', [RegistroController::class, 'mostrar'])->name('registro');
Route::post('/registro', [RegistroController::class, 'guardar'])->middleware('throttle:10,1')->name('registro.guardar');
Route::get('/registro/enviado', [RegistroController::class, 'enviado'])->name('registro.enviado');

// Recuperar contraseña (SCRUM-39)
Route::get('/recuperar', [RecuperacionController::class, 'formulario'])->name('recuperar');
Route::post('/recuperar', [RecuperacionController::class, 'pedir'])->middleware('throttle:6,1')->name('recuperar.pedir');
Route::get('/recuperar/solicitud', [RecuperacionController::class, 'solicitud'])->name('recuperar.solicitud');
Route::get('/recuperar/correo', [RecuperacionController::class, 'correo'])->name('recuperar.correo');
Route::get('/restablecer/{token}', [RecuperacionController::class, 'restablecer'])->name('password.restablecer');
Route::post('/restablecer/{token}', [RecuperacionController::class, 'guardar'])->middleware('throttle:10,1')->name('password.guardar');

// Solo con sesión iniciada (si no, Laravel redirige a la ruta 'login')
Route::middleware(['auth', 'cuenta.vigente', 'clave.vigente'])->group(function () {
    Route::get('/cambiar-clave', [ClaveController::class, 'formulario'])->name('clave.formulario');
    Route::post('/cambiar-clave', [ClaveController::class, 'guardar'])->middleware('throttle:10,1')->name('clave.guardar');

    Route::get('/panel', [PanelController::class, 'mostrar'])->name('panel');
    Route::post('/logout', [LoginController::class, 'salir'])->name('logout');

    // Cada sección se abre con su módulo; los de cada rol se definen en "Usuarios y roles" (SCRUM-49).

    // Caja: apertura (SCRUM-41).
    Route::middleware('modulo:caja')->group(function () {
        Route::get('caja', [CajaController::class, 'index'])->name('caja.index');
        Route::post('caja/abrir', [CajaController::class, 'abrir'])->name('caja.abrir');
    });

    // Reportes: resumen del día, platos, horas y reporte semanal.
    Route::middleware('modulo:reportes')->group(function () {
        Route::get('resumen', [ResumenController::class, 'index'])->name('resumen.index');                    // SCRUM-27
        Route::get('resumen/datos', [ResumenController::class, 'datos'])->name('resumen.datos');

        Route::get('reportes/platos', [ReporteController::class, 'platos'])->name('reportes.platos');        // SCRUM-22
        Route::get('reportes/horas', [ReporteController::class, 'horas'])->name('reportes.horas');           // SCRUM-33
        Route::get('reportes/semanal', [ReporteController::class, 'semanal'])->name('reportes.semanal');     // SCRUM-45
    });

    // Compras de bebidas (SCRUM-21).
    Route::middleware('modulo:compras')->group(function () {
        Route::get('compras', [CompraController::class, 'index'])->name('compras.index');
        Route::post('compras', [CompraController::class, 'guardar'])->name('compras.guardar');
    });

    // Menú y zonas de delivery (SCRUM-35, 40, 50 y 55).
    Route::middleware('modulo:menu')->group(function () {
        Route::get('menu', [MenuController::class, 'index'])->name('menu.index');
        Route::get('menu/nuevo', [MenuController::class, 'crear'])->name('menu.crear');
        Route::post('menu', [MenuController::class, 'guardar'])->name('menu.guardar');
        Route::get('menu/{producto}/editar', [MenuController::class, 'editar'])->whereNumber('producto')->name('menu.editar');
        Route::put('menu/{producto}', [MenuController::class, 'actualizar'])->whereNumber('producto')->name('menu.actualizar');
        Route::delete('menu/{producto}', [MenuController::class, 'eliminar'])->whereNumber('producto')->name('menu.eliminar');

        Route::get('zonas', [ZonaController::class, 'index'])->name('zonas.index');
        Route::get('zonas/nueva', [ZonaController::class, 'crear'])->name('zonas.crear');
        Route::post('zonas', [ZonaController::class, 'guardar'])->name('zonas.guardar');
        Route::get('zonas/lluvia', [ZonaController::class, 'lluvia'])->name('zonas.lluvia');
        Route::put('zonas/lluvia', [ZonaController::class, 'guardarLluvia'])->name('zonas.lluvia.guardar');
        Route::get('zonas/{zona}/editar', [ZonaController::class, 'editar'])->whereNumber('zona')->name('zonas.editar');
        Route::put('zonas/{zona}', [ZonaController::class, 'actualizar'])->whereNumber('zona')->name('zonas.actualizar');
        Route::get('zonas/{zona}/eliminar', [ZonaController::class, 'confirmarEliminar'])->whereNumber('zona')->name('zonas.confirmar-eliminar');
        Route::delete('zonas/{zona}', [ZonaController::class, 'eliminar'])->whereNumber('zona')->name('zonas.eliminar');
    });

    // Solo la propietaria: usuarios, roles, historial de pedidos e historial de cajas.
    Route::middleware('rol:Propietaria')->group(function () {
        // Historial de pedidos con su detalle (SCRUM-28 y SCRUM-57).
        Route::get('historial', [HistorialController::class, 'index'])->name('historial.index');
        Route::get('historial/{pedido}', [HistorialController::class, 'mostrar'])->whereNumber('pedido')->name('historial.mostrar');

        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('usuarios/nuevo', [UsuarioController::class, 'crear'])->name('usuarios.crear');          // SCRUM-54
        Route::post('usuarios', [UsuarioController::class, 'guardar'])->name('usuarios.guardar');
        Route::delete('usuarios/{usuario}', [UsuarioController::class, 'eliminar'])->whereNumber('usuario')->name('usuarios.eliminar');
        Route::post('usuarios/{usuario}/roles', [UsuarioController::class, 'guardarRoles'])->whereNumber('usuario')->name('usuarios.roles');
        Route::post('usuarios/{usuario}/aprobar', [UsuarioController::class, 'aprobar'])->whereNumber('usuario')->name('usuarios.aprobar');
        Route::post('usuarios/{usuario}/rechazar', [UsuarioController::class, 'rechazar'])->whereNumber('usuario')->name('usuarios.rechazar');
        Route::post('usuarios/{usuario}/restablecer', [UsuarioController::class, 'restablecer'])->whereNumber('usuario')->name('usuarios.restablecer');
        Route::post('usuarios/mi-correo', [UsuarioController::class, 'guardarCorreo'])->name('usuarios.correo');
        Route::post('usuarios/{usuario}/correo', [UsuarioController::class, 'corregirCorreo'])->whereNumber('usuario')->name('usuarios.corregir-correo');

        Route::get('roles', [RolController::class, 'index'])->name('roles.index');                           // SCRUM-49
        Route::post('roles', [RolController::class, 'guardar'])->name('roles.guardar');
        Route::get('roles/{rol}/editar', [RolController::class, 'editar'])->whereNumber('rol')->name('roles.editar');
        Route::put('roles/{rol}', [RolController::class, 'actualizar'])->whereNumber('rol')->name('roles.actualizar');
        Route::delete('roles/{rol}', [RolController::class, 'eliminar'])->whereNumber('rol')->name('roles.eliminar');

        Route::get('cajas', [HistorialCajaController::class, 'index'])->name('cajas.index');                 // SCRUM-44
        Route::get('cajas/{caja}/arqueo', [HistorialCajaController::class, 'arqueo'])->whereNumber('caja')->name('cajas.arqueo');
    });
});
