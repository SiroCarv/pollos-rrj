<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PanelController::class, 'inicio'])->name('inicio');

// Acceso
Route::get('/login', [LoginController::class, 'mostrar'])->name('login');
Route::post('/login', [LoginController::class, 'entrar'])->name('login.entrar');

// Solo con sesión iniciada (si no, Laravel redirige a la ruta 'login')
Route::middleware('auth')->group(function () {
    Route::get('/panel', [PanelController::class, 'mostrar'])->name('panel');
    Route::post('/logout', [LoginController::class, 'salir'])->name('logout');

    // Panel web: solo la propietaria (administración). La cajera y la cocina trabajan desde la app Kotlin (routes/api.php).
    Route::middleware('rol:Propietaria')->group(function () {
        Route::get('compras', [CompraController::class, 'index'])->name('compras.index');
        Route::post('compras', [CompraController::class, 'guardar'])->name('compras.guardar');

        Route::get('reportes/platos', [ReporteController::class, 'platos'])->name('reportes.platos');
        Route::get('reportes/horas', [ReporteController::class, 'horas'])->name('reportes.horas');

        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('usuarios/{usuario}/roles', [UsuarioController::class, 'guardarRoles'])->whereNumber('usuario')->name('usuarios.roles');
    });
});
