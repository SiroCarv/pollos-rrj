<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompraProveedor extends Model
{
    protected $table = 'compra_proveedor';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['fecha_trabajo' => 'date:Y-m-d'];

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}
