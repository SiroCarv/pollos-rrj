<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\RegistroUsuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Crear usuario desde la web (W12, SCRUM-38): la cuenta queda pendiente hasta que la propietaria la apruebe. */
class RegistroController extends Controller
{
    public function mostrar(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('panel');
        }

        return view('auth.registro', ['roles' => RegistroUsuario::rolesOfrecidos()]);
    }

    public function guardar(Request $request, RegistroUsuario $registro): RedirectResponse
    {
        $datos = $request->validate(RegistroUsuario::reglas(), RegistroUsuario::mensajes());
        $registro->registrar($datos);

        // Evita reenviar el formulario al recargar: la pantalla "Solicitud enviada" solo se ve una vez.
        return redirect()->route('registro.enviado')->with('solicitud_enviada', true);
    }

    /** Solicitud enviada (M28 / W12 paso final). */
    public function enviado(): View|RedirectResponse
    {
        if (! session('solicitud_enviada')) {
            return redirect()->route('login');
        }

        return view('auth.registro-enviado');
    }
}
