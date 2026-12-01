<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe una ruta a quienes tengan alguno de los módulos indicados (RF-01.2, RF-01.6, RNF-04).
 * Uso en rutas: ->middleware('modulo:pedidos,cocina')
 */
class ExigirModulo
{
    public function handle(Request $request, Closure $next, string ...$modulos): Response
    {
        if (! $request->user()?->puede(...$modulos)) {
            abort(403, 'Su usuario no tiene permiso para esta función.');
        }

        return $next($request);
    }
}
