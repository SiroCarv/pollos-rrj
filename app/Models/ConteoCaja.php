<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cantidad de billetes o monedas de una denominación, contados al abrir o al cerrar una caja. */
class ConteoCaja extends Model
{
    protected $table = 'conteo_caja';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['denominacion' => 'float', 'subtotal' => 'float'];
}
