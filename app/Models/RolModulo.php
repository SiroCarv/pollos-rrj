<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un módulo al que accede un rol (tabla `rol_modulo`, clave compuesta rol_id + modulo). */
class RolModulo extends Model
{
    protected $table = 'rol_modulo';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['rol_id', 'modulo'];
}
