<?php

namespace App\Services;

use App\Mail\EnlaceRecuperacion;
use App\Models\SolicitudRecuperacion;
use App\Models\TokenAcceso;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Recuperar la contraseña (CU-17, RF-01.5, SCRUM-39). La usan la web y la app.
 *
 *  - Cuenta con correo (todas las que se crean ahora y la de la propietaria): se envía a ese correo un enlace
 *    de un solo uso, válido por 60 minutos, para elegir una contraseña nueva.
 *  - Cuenta antigua sin correo (que no sea la propietaria): queda una solicitud; la propietaria la atiende en
 *    "Usuarios y roles", el sistema genera una contraseña temporal y obliga a cambiarla en el primer ingreso.
 *
 * Del enlace solo se guarda el hash SHA-256, igual que los tokens de la app.
 */
class Recuperacion
{
    public const MINUTOS_ENLACE = 60;

    private const TABLA = 'password_reset_tokens';

    /** Letras y números que no se confunden al dictarlos (sin 0/o, 1/l/i). */
    private const ALFABETO = 'abcdefghjkmnpqrstuvwxyz23456789';

    public static function reglasClave(): array
    {
        return ['required', 'string', 'min:8', 'max:255', 'confirmed'];
    }

    public static function mensajesClave(): array
    {
        return [
            'password_actual.required' => 'Escribe la contraseña temporal que te dieron.',
            'password.required'        => 'Escribe la nueva contraseña.',
            'password.min'             => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'       => 'Las contraseñas no coinciden.',
        ];
    }

    /**
     * Primer paso: el usuario escribe su nombre de usuario.
     *
     * @return array{tipo: 'solicitud'|'correo', correo?: string}
     */
    public function pedir(string $login): array
    {
        $usuario = Usuario::where('usuario', trim($login))->first();

        if (! $usuario || $usuario->eliminado_en) {
            $this->error('No existe un usuario «' . trim($login) . '». Revisa cómo está escrito.');
        }
        if ($usuario->estado === Usuario::PENDIENTE) {
            $this->error('Tu cuenta todavía está esperando la aprobación de la propietaria.');
        }
        if ($usuario->estado !== Usuario::ACTIVO || ! $usuario->activo) {
            $this->error('Tu cuenta no está habilitada. Habla con la propietaria.');
        }

        if ($usuario->email || $usuario->tieneRol('Propietaria')) {
            return ['tipo' => 'correo', 'correo' => self::ocultarCorreo($this->enviarEnlace($usuario))];
        }

        // Una sola solicitud pendiente por persona.
        SolicitudRecuperacion::firstOrCreate(
            ['usuario_id' => $usuario->id, 'atendida' => false],
            ['fecha_solicitud' => now()],
        );

        return ['tipo' => 'solicitud'];
    }

    /** Envía el enlace al correo registrado (reemplaza al anterior) y devuelve ese correo. */
    private function enviarEnlace(Usuario $usuario): string
    {
        if (! $usuario->email) {
            $this->error('Tu usuario no tiene un correo registrado, así que no se puede enviar el enlace.');
        }

        $token = Str::random(64);
        DB::table(self::TABLA)->updateOrInsert(
            ['email' => $usuario->email],
            ['token' => hash('sha256', $token), 'created_at' => now()],
        );

        // La dirección sale de APP_URL (el dominio del sistema) y no de la petición, que se puede falsificar.
        $enlace = rtrim(config('app.url'), '/') . route('password.restablecer', $token, false);

        try {
            Mail::to($usuario->email)->send(new EnlaceRecuperacion($usuario->nombre_completo, $enlace, self::MINUTOS_ENLACE));
        } catch (Throwable $e) {
            report($e);
            DB::table(self::TABLA)->where('email', $usuario->email)->delete();
            $this->error('No se pudo enviar el correo. Revisa la conexión a internet e intenta de nuevo.');
        }

        return $usuario->email;
    }

    /** El usuario de un enlace que todavía sirve, o null si no existe, venció o ya se usó. */
    public function usuarioDelEnlace(string $token): ?Usuario
    {
        $fila = DB::table(self::TABLA)->where('token', hash('sha256', $token))->first();

        if (! $fila || Carbon::parse($fila->created_at)->addMinutes(self::MINUTOS_ENLACE)->isPast()) {
            return null;
        }

        return Usuario::where('email', $fila->email)->where('activo', true)->where('estado', Usuario::ACTIVO)->first();
    }

    /** Guarda la contraseña elegida desde el enlace. Devuelve false si el enlace ya no sirve. */
    public function restablecer(string $token, string $clave): bool
    {
        $usuario = $this->usuarioDelEnlace($token);

        if (! $usuario) {
            return false;
        }

        return DB::transaction(function () use ($usuario, $token, $clave) {
            // Un solo uso: solo sigue quien logra borrar el enlace.
            if (DB::table(self::TABLA)->where('token', hash('sha256', $token))->delete() === 0) {
                return false;
            }

            $usuario->update(['password' => Hash::make($clave), 'debe_cambiar_password' => false]);
            SolicitudRecuperacion::where('usuario_id', $usuario->id)->where('atendida', false)
                ->update(['atendida' => true, 'fecha_atencion' => now()]);
            $this->cerrarSesiones($usuario);

            return true;
        });
    }

    /** La propietaria atiende una solicitud: devuelve la contraseña temporal (se muestra una sola vez). */
    public function darClaveTemporal(Usuario $usuario): string
    {
        $clave = '';
        for ($i = 0; $i < 10; $i++) {
            $clave .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
        }

        DB::transaction(function () use ($usuario, $clave) {
            $usuario->update(['password' => Hash::make($clave), 'debe_cambiar_password' => true]);
            SolicitudRecuperacion::where('usuario_id', $usuario->id)->where('atendida', false)
                ->update(['atendida' => true, 'fecha_atencion' => now()]);
            $this->cerrarSesiones($usuario);
        });

        return $clave;
    }

    /**
     * Cambio obligatorio en el primer ingreso con la contraseña temporal. Se cierran las demás sesiones
     * del usuario; la actual (web o app) sigue abierta.
     */
    public function cambiarTemporal(Usuario $usuario, string $actual, string $nueva, ?string $sesion = null, ?TokenAcceso $token = null): void
    {
        if (! Hash::check($actual, $usuario->password)) {
            throw ValidationException::withMessages(['password_actual' => 'La contraseña temporal no es correcta.']);
        }
        if ($actual === $nueva) {
            throw ValidationException::withMessages(['password' => 'La nueva contraseña debe ser distinta de la temporal.']);
        }

        $usuario->update(['password' => Hash::make($nueva), 'debe_cambiar_password' => false]);
        $this->cerrarSesiones($usuario, $sesion, $token);
    }

    /** "rosa.mamani@gmail.com" -> "r•••@gmail.com" */
    public static function ocultarCorreo(string $correo): string
    {
        [$nombre, $dominio] = explode('@', $correo, 2) + [1 => ''];

        return mb_substr($nombre, 0, 1) . '•••@' . $dominio;
    }

    private function cerrarSesiones(Usuario $usuario, ?string $salvoSesion = null, ?TokenAcceso $salvoToken = null): void
    {
        TokenAcceso::where('usuario_id', $usuario->id)
            ->when($salvoToken, fn ($q) => $q->where('id', '!=', $salvoToken->id))
            ->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $usuario->id)
                ->when($salvoSesion, fn ($q) => $q->where('id', '!=', $salvoSesion))
                ->delete();
        }
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['usuario' => $mensaje]);
    }
}
