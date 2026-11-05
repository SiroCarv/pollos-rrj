<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArqueoCaja extends Model
{
    protected $table = 'arqueo_caja';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['fecha_trabajo' => 'date:Y-m-d', 'cerrado_en' => 'datetime'];

    /** Jornada abierta: tiene caja inicial y aún no se cerró. */
    public static function abierta(): ?self
    {
        return static::whereNull('cerrado_en')->orderByDesc('fecha_trabajo')->first();
    }
}
