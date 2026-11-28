<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una compra de bebidas anotada por la propietaria (SCRUM-21, CU-04). */
class CompraProveedor extends Model
{
    protected $table = 'compra_proveedor';

    public $timestamps = false;

    protected $fillable = ['proveedor_id', 'usuario_id', 'fecha_trabajo', 'producto_descripcion', 'cantidad', 'precio_unitario', 'total'];

    protected $casts = [
        'fecha_trabajo'   => 'date:Y-m-d',
        'cantidad'        => 'integer',
        'precio_unitario' => 'decimal:2',
        'total'           => 'decimal:2',
    ];

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
