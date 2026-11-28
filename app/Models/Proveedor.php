<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A quién se le compran las bebidas (SCRUM-21). */
class Proveedor extends Model
{
    protected $table = 'proveedor';

    public $timestamps = false;

    protected $fillable = ['nombre', 'contacto', 'telefono'];

    public function compras(): HasMany
    {
        return $this->hasMany(CompraProveedor::class, 'proveedor_id');
    }
}
