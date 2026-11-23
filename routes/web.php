<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\ZonaController;
use Illuminate\Support\Facades\Route;

/*
| Panel web (Blade + sesión). Solo contiene lo que piden las historias de los Sprints 1 a 3:
|   - acceso: iniciar sesión (SCRUM-24) y crear usuario con aprobación (SCRUM-38)
|   - Usuarios y roles: roles y aprobación de cuentas (SCRUM-37, SCRUM-38)
|   - Zonas de delivery: barrios y tarifas de la moto (SCRUM-40)
| Los pedidos, el cobro, la cocina y la caja se usan desde la app Kotlin (routes/api.php).
*/

Route::get('/', [PanelController::class, 'inicio'])->name('inicio');

// Acceso
Route::get('/login', [LoginController::class, 'mostrar'])->name('login');
Route::post('/login', [LoginController::class, 'entrar'])->name('login.entrar');

// Crear usuario (queda pendiente hasta que la propietaria lo apruebe)
Route::get('/registro', [RegistroController::class, 'mostrar'])->name('registro');
Route::post('/registro', [RegistroController::class, 'guardar'])->middleware('throttle:10,1')->name('registro.guardar');
Route::get('/registro/enviado', [RegistroController::class, 'enviado'])->name('registro.enviado');

// Solo con sesión iniciada (si no, Laravel redirige a la ruta 'login')
Route::middleware('auth')->group(function () {
    Route::get('/panel', [PanelController::class, 'mostrar'])->name('panel');
    Route::post('/logout', [LoginController::class, 'salir'])->name('logout');

    // Panel web: solo la propietaria (administración). La cajera y la cocina trabajan desde la app Kotlin (routes/api.php).
    Route::middleware('rol:Propietaria')->group(function () {
        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('usuarios/{usuario}/roles', [UsuarioController::class, 'guardarRoles'])->whereNumber('usuario')->name('usuarios.roles');
        Route::post('usuarios/{usuario}/aprobar', [UsuarioController::class, 'aprobar'])->whereNumber('usuario')->name('usuarios.aprobar');
        Route::post('usuarios/{usuario}/rechazar', [UsuarioController::class, 'rechazar'])->whereNumber('usuario')->name('usuarios.rechazar');

        Route::get('zonas', [ZonaController::class, 'index'])->name('zonas.index');
        Route::get('zonas/nueva', [ZonaController::class, 'crear'])->name('zonas.crear');
        Route::post('zonas', [ZonaController::class, 'guardar'])->name('zonas.guardar');
        Route::get('zonas/{zona}/editar', [ZonaController::class, 'editar'])->whereNumber('zona')->name('zonas.editar');
        Route::put('zonas/{zona}', [ZonaController::class, 'actualizar'])->whereNumber('zona')->name('zonas.actualizar');
        Route::get('zonas/{zona}/eliminar', [ZonaController::class, 'confirmarEliminar'])->whereNumber('zona')->name('zonas.confirmar-eliminar');
        Route::delete('zonas/{zona}', [ZonaController::class, 'eliminar'])->whereNumber('zona')->name('zonas.eliminar');
    });
});
