<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PanelController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PanelController::class, 'inicio'])->name('inicio');

// Acceso
Route::get('/login', [LoginController::class, 'mostrar'])->name('login');
Route::post('/login', [LoginController::class, 'entrar'])->name('login.entrar');

// Solo con sesión iniciada (si no, Laravel redirige a la ruta 'login')
Route::middleware('auth')->group(function () {
    Route::get('/panel', [PanelController::class, 'mostrar'])->name('panel');
    Route::post('/logout', [LoginController::class, 'salir'])->name('logout');
});
