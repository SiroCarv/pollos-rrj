<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Rol de usuario. Los tres roles base (propietaria, cajera y cocina) no se eliminan ni cambian;
 * la propietaria puede crear otros y elegir a qué módulos entra cada uno (SCRUM-49, RF-01.6).
 */
class Rol extends Model
{
    public const PROPIETARIA = 'Propietaria';

    /** Módulos que se pueden dar a un rol. "Usuarios y roles" y el historial de cajas son solo de la propietaria. */
    public const MODULOS = [
        'pedidos'  => 'Pedidos y cobro',
        'cocina'   => 'Cocina',
        'caja'     => 'Caja',
        'compras'  => 'Compras',
        'menu'     => 'Menú y zonas',
        'reportes' => 'Reportes',
    ];

    /** Roles base y sus módulos (la propietaria siempre tiene todos). */
    public const BASE = [
        self::PROPIETARIA => ['pedidos', 'cocina', 'caja', 'compras', 'menu', 'reportes'],
        'Cajera'          => ['pedidos', 'caja'],
        'Cocina'          => ['cocina'],
    ];

    protected $table = 'rol';

    public $timestamps = false;

    protected $fillable = ['nombre', 'es_base'];

    protected $casts = ['es_base' => 'boolean'];

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'usuario_rol', 'rol_id', 'usuario_id');
    }

    public function modulos(): HasMany
    {
        return $this->hasMany(RolModulo::class, 'rol_id');
    }

    /** Claves de los módulos del rol, en el orden de la lista. */
    public function clavesModulos(): array
    {
        $propios = $this->nombre === self::PROPIETARIA ? array_keys(self::MODULOS) : $this->modulos->pluck('modulo')->all();

        return array_values(array_intersect(array_keys(self::MODULOS), $propios));
    }

    /** "Pedidos y cobro, cocina" */
    public function getModulosTextoAttribute(): string
    {
        $nombres = array_map(fn (string $m) => self::MODULOS[$m], $this->clavesModulos());

        return Str::ucfirst(Str::lower(implode(', ', $nombres)));
    }

    /** Reemplaza los módulos del rol. */
    public function guardarModulos(array $modulos): void
    {
        $this->modulos()->delete();
        foreach (array_intersect(array_keys(self::MODULOS), $modulos) as $modulo) {
            RolModulo::create(['rol_id' => $this->id, 'modulo' => $modulo]);
        }
        $this->unsetRelation('modulos');
    }
}
