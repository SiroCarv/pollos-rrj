<?php

use App\Http\Controllers\Auth\ClaveController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperacionController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\ZonaController;
use Illuminate\Support\Facades\Route;

/*
| Panel web (Blade + sesión). Solo contiene lo que piden las historias de los Sprints 1 a 4:
|   - acceso: iniciar sesión (SCRUM-24, SCRUM-26), crear usuario con aprobación (SCRUM-38) y recuperar contraseña (SCRUM-39)
|   - Usuarios y roles: roles y aprobación de cuentas (SCRUM-37, SCRUM-38)
|   - Zonas de delivery: barrios y tarifas de la moto (SCRUM-40)
|   - Caja: apertura (SCRUM-41)
|   - Compras de bebidas (SCRUM-21) y reportes (SCRUM-22, SCRUM-33)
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
Route::middleware(['auth', 'clave.vigente'])->group(function () {
    Route::get('/cambiar-clave', [ClaveController::class, 'formulario'])->name('clave.formulario');
    Route::post('/cambiar-clave', [ClaveController::class, 'guardar'])->middleware('throttle:10,1')->name('clave.guardar');

    Route::get('/panel', [PanelController::class, 'mostrar'])->name('panel');
    Route::post('/logout', [LoginController::class, 'salir'])->name('logout');

    // Caja: la abren la cajera o la propietaria (SCRUM-41).
    Route::middleware('rol:Cajera,Propietaria')->group(function () {
        Route::get('caja', [CajaController::class, 'index'])->name('caja.index');
        Route::post('caja/abrir', [CajaController::class, 'abrir'])->name('caja.abrir');
    });

    // Administración: solo la propietaria. Los pedidos, el cobro y la cocina se trabajan desde la app (routes/api.php).
    Route::middleware('rol:Propietaria')->group(function () {
        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('usuarios/{usuario}/roles', [UsuarioController::class, 'guardarRoles'])->whereNumber('usuario')->name('usuarios.roles');
        Route::post('usuarios/{usuario}/aprobar', [UsuarioController::class, 'aprobar'])->whereNumber('usuario')->name('usuarios.aprobar');
        Route::post('usuarios/{usuario}/rechazar', [UsuarioController::class, 'rechazar'])->whereNumber('usuario')->name('usuarios.rechazar');
        Route::post('usuarios/{usuario}/restablecer', [UsuarioController::class, 'restablecer'])->whereNumber('usuario')->name('usuarios.restablecer');
        Route::post('usuarios/mi-correo', [UsuarioController::class, 'guardarCorreo'])->name('usuarios.correo');
        Route::post('usuarios/{usuario}/correo', [UsuarioController::class, 'corregirCorreo'])->whereNumber('usuario')->name('usuarios.corregir-correo');

        // Compras de bebidas (SCRUM-21) y reportes (SCRUM-22 y SCRUM-33).
        Route::get('compras', [CompraController::class, 'index'])->name('compras.index');
        Route::post('compras', [CompraController::class, 'guardar'])->name('compras.guardar');
        Route::get('reportes/platos', [ReporteController::class, 'platos'])->name('reportes.platos');
        Route::get('reportes/horas', [ReporteController::class, 'horas'])->name('reportes.horas');

        Route::get('zonas', [ZonaController::class, 'index'])->name('zonas.index');
        Route::get('zonas/nueva', [ZonaController::class, 'crear'])->name('zonas.crear');
        Route::post('zonas', [ZonaController::class, 'guardar'])->name('zonas.guardar');
        Route::get('zonas/{zona}/editar', [ZonaController::class, 'editar'])->whereNumber('zona')->name('zonas.editar');
        Route::put('zonas/{zona}', [ZonaController::class, 'actualizar'])->whereNumber('zona')->name('zonas.actualizar');
        Route::get('zonas/{zona}/eliminar', [ZonaController::class, 'confirmarEliminar'])->whereNumber('zona')->name('zonas.confirmar-eliminar');
        Route::delete('zonas/{zona}', [ZonaController::class, 'eliminar'])->whereNumber('zona')->name('zonas.eliminar');
    });
});
