<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quien entró con una contraseña temporal no puede usar el sistema hasta elegir una nueva (SCRUM-39).
 * Uso en rutas: ->middleware('clave.vigente')
 */
class ExigirClaveNueva
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->debe_cambiar_password) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            if ($request->is('api/yo', 'api/logout', 'api/cambiar-clave')) {
                return $next($request);
            }

            return response()->json(['message' => 'Primero elija una nueva contraseña.', 'codigo' => 'cambiar_clave'], 403);
        }

        if ($request->routeIs('clave.*', 'logout')) {
            return $next($request);
        }

        return redirect()->route('clave.formulario');
    }
}
