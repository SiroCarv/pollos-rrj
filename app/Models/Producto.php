<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producto extends Model
{
    protected $table = 'producto';

    public $timestamps = false;

    protected $fillable = ['categoria_id', 'nombre', 'descripcion', 'precio', 'disponible', 'imagen'];

    protected $casts = ['precio' => 'decimal:2', 'disponible' => 'boolean'];

    /** "Pollo económico pierna" -> "pierna" para las pantallas de la cajera. */
    public function getNombreCortoAttribute(): string
    {
        return ucfirst(str_replace('Pollo económico ', '', $this->nombre));
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProducto::class, 'categoria_id');
    }
}
