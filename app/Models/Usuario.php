<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    protected $fillable = ['nombre_completo', 'usuario', 'password', 'activo'];

    protected $hidden = ['password'];

    protected $casts = ['activo' => 'boolean'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol', 'usuario_id', 'rol_id');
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
