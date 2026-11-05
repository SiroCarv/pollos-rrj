<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Token de la app móvil. El valor en claro solo existe en la respuesta del login. */
class TokenAcceso extends Model
{
    protected $table = 'token_acceso';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['creado_en' => 'datetime', 'ultimo_uso' => 'datetime', 'expira_en' => 'datetime'];

    /** Días de vigencia de un token desde el inicio de sesión. */
    public const VIGENCIA_DIAS = 30;

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Crea un token nuevo y devuelve [modelo, token en claro]. */
    public static function emitir(Usuario $usuario, ?string $dispositivo): array
    {
        $claro = Str::random(48);
        $modelo = static::create([
            'usuario_id' => $usuario->id,
            'dispositivo' => $dispositivo ? Str::limit($dispositivo, 80, '') : null,
            'token_hash' => self::hash($claro),
            'expira_en' => now()->addDays(self::VIGENCIA_DIAS),
        ]);

        return [$modelo, $usuario->id . '|' . $claro];
    }

    /** Busca el token vigente a partir de "id|valor". */
    public static function buscar(string $enClaro): ?self
    {
        [$id, $valor] = array_pad(explode('|', $enClaro, 2), 2, null);
        if (! $id || ! $valor || ! ctype_digit($id)) {
            return null;
        }

        $token = static::where('usuario_id', (int) $id)->where('token_hash', self::hash($valor))->first();

        return $token && (! $token->expira_en || $token->expira_en->isFuture()) ? $token : null;
    }
}
