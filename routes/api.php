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
Route::post('registro', [AuthController::class, 'registro'])->middleware('throttle:10,1');   // M26: queda pendiente de aprobación

Route::middleware('token')->group(function () {
    Route::get('yo', [AuthController::class, 'yo']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Cajera y propietaria: pedido, cobro y entrega
    Route::middleware('rol:Cajera,Propietaria')->group(function () {
        Route::get('menu', MenuController::class);
        Route::post('pedidos/calcular', [PedidoController::class, 'calcular']);
        Route::get('pedidos', [PedidoController::class, 'index']);
        Route::post('pedidos', [PedidoController::class, 'guardar']);
        Route::post('pedidos/{pedido}/entregar', [PedidoController::class, 'entregar'])->whereNumber('pedido');
    });

    // Detalle de un pedido: lo ven caja y cocina
    Route::get('pedidos/{pedido}', [PedidoController::class, 'mostrar'])->whereNumber('pedido')->middleware('rol:Cajera,Cocina,Propietaria');

    // Cocina y propietaria
    Route::middleware('rol:Cocina,Propietaria')->prefix('cocina')->group(function () {
        Route::get('/', [CocinaController::class, 'cola']);
        Route::post('{pedido}/iniciar', [CocinaController::class, 'iniciar'])->whereNumber('pedido');
        Route::post('{pedido}/listo', [CocinaController::class, 'listo'])->whereNumber('pedido');
    });

    // Solo propietaria: caja y arqueo
    Route::middleware('rol:Propietaria')->prefix('caja')->group(function () {
        Route::get('/', [CajaController::class, 'estado']);
        Route::post('abrir', [CajaController::class, 'abrir']);
        Route::post('conteo', [CajaController::class, 'contar']);
        Route::post('cerrar', [CajaController::class, 'cerrar']);
    });
});
