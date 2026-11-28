<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Usuario del sistema (tabla `usuario`). Reemplaza al modelo User de Laravel.
 * El nombre de usuario para ingresar es la columna `usuario`.
 */
class Usuario extends Authenticatable
{
    protected $table = 'usuario';

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;               // la tabla no tiene columna de actualización

    public const PENDIENTE = 'pendiente';
    public const ACTIVO = 'activo';
    public const RECHAZADO = 'rechazado';

    protected $fillable = ['nombre_completo', 'usuario', 'password', 'activo', 'estado', 'rol_solicitado_id', 'email', 'debe_cambiar_password'];

    protected $hidden = ['password'];

    protected $casts = ['activo' => 'boolean', 'debe_cambiar_password' => 'boolean'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol', 'usuario_id', 'rol_id');
    }

    /** Rol que pidió al registrarse (cajera o cocina); la propietaria lo confirma al aprobar la cuenta. */
    public function rolSolicitado(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_solicitado_id');
    }

    /** Avisos de "olvidé mi contraseña" que la propietaria todavía no atendió. */
    public function solicitudesPendientes(): HasMany
    {
        return $this->hasMany(SolicitudRecuperacion::class, 'usuario_id')->where('atendida', false);
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::PENDIENTE;
    }

    /** ¿Tiene alguno de estos roles? */
    public function tieneRol(string ...$roles): bool
    {
        return $this->roles->pluck('nombre')->intersect($roles)->isNotEmpty();
    }

    /** La tabla no tiene columna remember_token: se desactiva "recordarme". */
    public function getRememberTokenName()
    {
        return '';
    }
}
