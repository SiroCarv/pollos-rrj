<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedido';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'hay_lluvia'               => 'boolean',
        'pagado'                   => 'boolean',
        'fecha_trabajo'            => 'date:Y-m-d',
        'fecha_hora_pedido'        => 'datetime',
        'fecha_hora_pago'          => 'datetime',
        'fecha_hora_cocina_inicio' => 'datetime',
        'fecha_hora_listo'         => 'datetime',
        'fecha_hora_entregado'     => 'datetime',
    ];

    public const ESTADOS = [
        'pendiente'      => 'Pendiente',
        'en_preparacion' => 'En preparación',
        'listo'          => 'Listo',
        'entregado'      => 'Entregado',
    ];

    public const CANALES = ['presencial' => 'Presencial', 'telefono' => 'Telefónico', 'whatsapp' => 'WhatsApp'];
    public const ENTREGAS = ['llevar' => 'Llevar', 'mesa' => 'Mesa', 'delivery' => 'Delivery'];

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'pedido_id');
    }

    public function zona(): BelongsTo
    {
        // withTrashed: un pedido anterior conserva su barrio aunque la zona se haya eliminado.
        return $this->belongsTo(ZonaDelivery::class, 'zona_delivery_id')->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function getEstadoTextoAttribute(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function getCanalTextoAttribute(): string
    {
        return self::CANALES[$this->tipo_pedido] ?? $this->tipo_pedido;
    }

    public function getEntregaTextoAttribute(): string
    {
        return self::ENTREGAS[$this->tipo_entrega] ?? $this->tipo_entrega;
    }
}
