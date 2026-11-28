<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Aviso a la propietaria de que alguien del personal olvidó su contraseña (SCRUM-39). */
class SolicitudRecuperacion extends Model
{
    protected $table = 'solicitud_recuperacion';

    public $timestamps = false;

    protected $fillable = ['usuario_id', 'fecha_solicitud', 'atendida', 'fecha_atencion'];

    protected $casts = ['fecha_solicitud' => 'datetime', 'fecha_atencion' => 'datetime', 'atendida' => 'boolean'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
