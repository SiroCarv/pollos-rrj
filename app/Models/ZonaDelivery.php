<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Barrio de delivery con su tarifa de moto (SCRUM-15, SCRUM-16, SCRUM-40).
 * "Eliminar" es una baja lógica (W16, RF-04.3): la zona se desactiva y deja de aparecer en los pedidos nuevos, pero no se
 * borra (SoftDeletes), así los pedidos anteriores conservan su zona, su tarifa y su historial. Pausar una zona es
 * distinto: se desmarca «Zona activa» al editar y la zona sigue en la lista.
 */
class ZonaDelivery extends Model
{
    use SoftDeletes;

    protected $table = 'zona_delivery';

    public $timestamps = false;

    protected $fillable = ['nombre', 'tarifa_base', 'recargo_lluvia', 'activo'];

    protected $casts = ['tarifa_base' => 'decimal:2', 'recargo_lluvia' => 'decimal:2', 'activo' => 'boolean'];
}
