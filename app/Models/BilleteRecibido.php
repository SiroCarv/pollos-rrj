<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cantidad de billetes o monedas de una denominación que entregó el cliente al pagar en efectivo (SCRUM-48). */
class BilleteRecibido extends Model
{
    protected $table = 'billete_recibido';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['denominacion' => 'decimal:2', 'cantidad' => 'integer'];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
