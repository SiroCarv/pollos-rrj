<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetallePedido extends Model
{
    protected $table = 'detalle_pedido';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['pura_papa' => 'boolean', 'puro_arroz' => 'boolean'];

    public function producto(): BelongsTo
    {
        // Un ítem eliminado del menú sigue apareciendo en los pedidos que lo vendieron.
        return $this->belongsTo(Producto::class, 'producto_id')->withTrashed();
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
