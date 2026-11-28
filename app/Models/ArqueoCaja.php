<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Una caja: se abre, recibe las ventas y se cierra con su arqueo. Puede haber varias en la misma fecha de trabajo. */
class ArqueoCaja extends Model
{
    public const ABIERTA = 'abierta';
    public const CERRADA = 'cerrada';

    protected $table = 'arqueo_caja';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'fecha_trabajo'       => 'date:Y-m-d',
        'fecha_hora_apertura' => 'datetime',
        'fecha_hora_cierre'   => 'datetime',
    ];

    /** La caja abierta (solo puede haber una a la vez), o null si está cerrada. */
    public static function abierta(): ?self
    {
        return static::where('estado', self::ABIERTA)->orderByDesc('id')->first();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function usuarioCierre(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_cierre_id');
    }

    public function conteos(): HasMany
    {
        return $this->hasMany(ConteoCaja::class, 'arqueo_caja_id');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'arqueo_caja_id');
    }
}
