<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe una ruta a los usuarios que tengan alguno de los roles indicados (RF-01.2, RNF-04).
 * Uso en rutas: ->middleware('rol:Cajera,Propietaria')
 */
class ExigirRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario || ! $usuario->tieneRol(...$roles)) {
            abort(403, 'Su usuario no tiene permiso para esta función.');
        }

        return $next($request);
    }
}
