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

    protected $fillable = ['nombre_completo', 'usuario', 'password', 'activo', 'estado', 'rol_solicitado_id', 'email', 'debe_cambiar_password', 'eliminado_en'];

    protected $hidden = ['password'];

    protected $casts = ['activo' => 'boolean', 'debe_cambiar_password' => 'boolean', 'eliminado_en' => 'datetime'];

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

    /**
     * Módulos a los que accede, sumando los de todos sus roles (SCRUM-49). La propietaria accede a todos.
     *
     * @return array<int, string>
     */
    public function modulos(): array
    {
        if ($this->tieneRol(Rol::PROPIETARIA)) {
            return array_keys(Rol::MODULOS);
        }

        // Se consultan cada vez: un cambio en los módulos de un rol se aplica de inmediato a sus usuarios.
        $propios = RolModulo::whereIn('rol_id', $this->roles->pluck('id'))->pluck('modulo')->all();

        return array_values(array_intersect(array_keys(Rol::MODULOS), $propios));
    }

    /** ¿Entra a alguno de estos módulos? */
    public function puede(string ...$modulos): bool
    {
        return array_intersect($modulos, $this->modulos()) !== [];
    }

    /** ¿Registró ventas, compras o cajas? Entonces su fila se conserva para no perder el historial. */
    public function tieneHistorial(): bool
    {
        return Pedido::where('usuario_id', $this->id)->exists()
            || CompraProveedor::where('usuario_id', $this->id)->exists()
            || ArqueoCaja::where('usuario_id', $this->id)->orWhere('usuario_cierre_id', $this->id)->exists();
    }

    /** Una cuenta eliminada ya no se puede abrir ni cambiar desde ninguna ruta. */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->whereNull('eliminado_en');
    }

    /** La tabla no tiene columna remember_token: se desactiva "recordarme". */
    public function getRememberTokenName()
    {
        return '';
    }
}
