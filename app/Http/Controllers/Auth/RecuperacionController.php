<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Recuperacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas web para recuperar la contraseña (W13, W17 y W18; SCRUM-39). */
class RecuperacionController extends Controller
{
    public function formulario(): View
    {
        return view('auth.recuperar');
    }

    public function pedir(Request $request, Recuperacion $recuperacion): RedirectResponse
    {
        $datos = $request->validate(
            ['usuario' => ['required', 'string', 'max:50']],
            ['usuario.required' => 'Escribe tu usuario.'],
        );
        $r = $recuperacion->pedir($datos['usuario']);

        if ($r['tipo'] === 'correo') {
            return redirect()->route('recuperar.correo')->with(['correo' => $r['correo'], 'usuario' => trim($datos['usuario'])]);
        }

        return redirect()->route('recuperar.solicitud');
    }

    public function solicitud(): View
    {
        return view('auth.recuperar-solicitud');
    }

    /** W17: "Revisa tu correo". */
    public function correo(): View|RedirectResponse
    {
        if (! session('correo')) {
            return redirect()->route('recuperar');
        }
        session()->reflash();       // para que recargar la página no la pierda

        return view('auth.recuperar-correo', ['correo' => session('correo'), 'usuario' => session('usuario')]);
    }

    /** W18: la pantalla que abre el enlace del correo. */
    public function restablecer(string $token, Recuperacion $recuperacion): View
    {
        if (! $recuperacion->usuarioDelEnlace($token)) {
            return view('auth.enlace-invalido');
        }

        return view('auth.restablecer', compact('token'));
    }

    public function guardar(Request $request, string $token, Recuperacion $recuperacion): View|RedirectResponse
    {
        if (! $recuperacion->usuarioDelEnlace($token)) {
            return view('auth.enlace-invalido');
        }

        $datos = $request->validate(['password' => Recuperacion::reglasClave()], Recuperacion::mensajesClave());

        if (! $recuperacion->restablecer($token, $datos['password'])) {
            return view('auth.enlace-invalido');
        }

        return redirect()->route('login')->with('ok', 'Contraseña cambiada. Ya puedes ingresar con la nueva.');
    }
}
