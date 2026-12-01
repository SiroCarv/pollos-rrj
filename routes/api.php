<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CajaController;
use App\Http\Controllers\Api\CocinaController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PedidoController;
use Illuminate\Support\Facades\Route;

/*
| API JSON de la app móvil Kotlin (prefijo /api, sin sesión: token Bearer).
| El panel web (Blade) está en routes/web.php y no comparte pantallas con la app.
*/

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:30,1');
Route::get('registro/roles', [AuthController::class, 'rolesRegistro'])->middleware('throttle:60,1');   // M26: roles que se pueden pedir
Route::post('registro', [AuthController::class, 'registro'])->middleware('throttle:10,1');   // M26: queda pendiente de aprobación
Route::post('recuperar', [AuthController::class, 'recuperar'])->middleware('throttle:6,1');   // M27 (SCRUM-39)

Route::middleware(['token', 'clave.vigente'])->group(function () {
    Route::get('yo', [AuthController::class, 'yo']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('cambiar-clave', [AuthController::class, 'cambiarClave'])->middleware('throttle:10,1');   // M29

    // Las rutas se abren por módulo: los de cada rol se definen en "Usuarios y roles" (SCRUM-49).

    // Pedidos y cobro: pedido, cobro, entrega y anulación
    Route::middleware('modulo:pedidos')->group(function () {
        Route::get('menu', MenuController::class);
        Route::post('pedidos/calcular', [PedidoController::class, 'calcular']);
        Route::get('pedidos', [PedidoController::class, 'index']);
        Route::post('pedidos', [PedidoController::class, 'guardar']);
        Route::post('pedidos/{pedido}/entregar', [PedidoController::class, 'entregar'])->whereNumber('pedido');
        Route::post('pedidos/{pedido}/anular', [PedidoController::class, 'anular'])->whereNumber('pedido');   // SCRUM-36 y 46
    });

    // Detalle de un pedido: lo ven caja y cocina
    Route::get('pedidos/{pedido}', [PedidoController::class, 'mostrar'])->whereNumber('pedido')->middleware('modulo:pedidos,cocina');

    // Cocina: cola, estados y arroz agotado (SCRUM-34)
    Route::middleware('modulo:cocina')->prefix('cocina')->group(function () {
        Route::get('/', [CocinaController::class, 'cola']);
        Route::get('arroz', [CocinaController::class, 'arroz']);
        Route::post('arroz', [CocinaController::class, 'marcarArroz']);
        Route::post('{pedido}/iniciar', [CocinaController::class, 'iniciar'])->whereNumber('pedido');
        Route::post('{pedido}/listo', [CocinaController::class, 'listo'])->whereNumber('pedido');
    });

    // Caja y arqueo (SCRUM-41, 43 y 47)
    Route::middleware('modulo:caja')->prefix('caja')->group(function () {
        Route::get('/', [CajaController::class, 'estado']);
        Route::post('abrir', [CajaController::class, 'abrir']);
        Route::post('conteo', [CajaController::class, 'contar']);
        Route::post('cerrar', [CajaController::class, 'cerrar']);
        Route::get('{caja}/arqueo', [CajaController::class, 'arqueo'])->whereNumber('caja');
    });
});
