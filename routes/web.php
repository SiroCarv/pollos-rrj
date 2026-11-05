<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CocinaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\NuevoPedidoController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PedidoController;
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

    // Pedidos y cobro: cajera y propietaria (sprints 1 a 3)
    Route::middleware('rol:Cajera,Propietaria')->prefix('pedidos')->name('pedidos.')->group(function () {
        Route::get('nuevo', [NuevoPedidoController::class, 'iniciar'])->name('nuevo');
        Route::get('nuevo/platos', [NuevoPedidoController::class, 'platos'])->name('platos');
        Route::post('nuevo/platos', [NuevoPedidoController::class, 'guardarPlatos']);
        Route::get('nuevo/extras', [NuevoPedidoController::class, 'extras'])->name('extras');
        Route::post('nuevo/extras', [NuevoPedidoController::class, 'guardarExtras']);
        Route::get('nuevo/canal', [NuevoPedidoController::class, 'canal'])->name('canal');
        Route::post('nuevo/canal', [NuevoPedidoController::class, 'guardarCanal']);
        Route::get('nuevo/delivery', [NuevoPedidoController::class, 'delivery'])->name('delivery');
        Route::post('nuevo/delivery', [NuevoPedidoController::class, 'guardarDelivery']);
        Route::get('nuevo/resumen', [NuevoPedidoController::class, 'resumen'])->name('resumen');
        Route::get('nuevo/cobro', [NuevoPedidoController::class, 'cobro'])->name('cobro');
        Route::post('nuevo/cobro', [NuevoPedidoController::class, 'guardarCobro']);

        Route::get('/', [PedidoController::class, 'lista'])->name('lista');
        Route::get('{pedido}/registrado', [NuevoPedidoController::class, 'registrado'])->whereNumber('pedido')->name('registrado');
        Route::get('{pedido}', [PedidoController::class, 'detalle'])->whereNumber('pedido')->name('detalle');
        Route::post('{pedido}/entregar', [PedidoController::class, 'entregar'])->whereNumber('pedido')->name('entregar');
    });

    // Cocina: cocina y propietaria (sprint 2)
    Route::middleware('rol:Cocina,Propietaria')->prefix('cocina')->name('cocina.')->group(function () {
        Route::get('/', [CocinaController::class, 'cola'])->name('cola');
        Route::get('{pedido}', [CocinaController::class, 'detalle'])->whereNumber('pedido')->name('detalle');
        Route::post('{pedido}/iniciar', [CocinaController::class, 'iniciar'])->whereNumber('pedido')->name('iniciar');
        Route::post('{pedido}/listo', [CocinaController::class, 'listo'])->whereNumber('pedido')->name('listo');
    });

    // Administración: solo propietaria (sprints 1, 3 y 4)
    Route::middleware('rol:Propietaria')->group(function () {
        Route::prefix('caja')->name('caja.')->group(function () {
            Route::get('/', [CajaController::class, 'index'])->name('index');
            Route::post('abrir', [CajaController::class, 'abrir'])->name('abrir');
            Route::post('conteo', [CajaController::class, 'contar'])->name('contar');
            Route::get('resultado', [CajaController::class, 'resultado'])->name('resultado');
            Route::post('cerrar', [CajaController::class, 'cerrar'])->name('cerrar');
        });

        Route::get('compras', [CompraController::class, 'index'])->name('compras.index');
        Route::post('compras', [CompraController::class, 'guardar'])->name('compras.guardar');

        Route::get('reportes/platos', [ReporteController::class, 'platos'])->name('reportes.platos');
        Route::get('reportes/horas', [ReporteController::class, 'horas'])->name('reportes.horas');

        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('usuarios/{usuario}/roles', [UsuarioController::class, 'guardarRoles'])->whereNumber('usuario')->name('usuarios.roles');
    });
});
