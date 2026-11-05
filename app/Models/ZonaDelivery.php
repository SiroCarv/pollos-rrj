<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZonaDelivery extends Model
{
    protected $table = 'zona_delivery';

    public $timestamps = false;

    protected $fillable = ['nombre', 'tarifa_base', 'recargo_lluvia', 'activo'];

    protected $casts = ['tarifa_base' => 'decimal:2', 'recargo_lluvia' => 'decimal:2', 'activo' => 'boolean'];
}
