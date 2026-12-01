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
        'anulado'        => 'Anulado',
    ];

    public const CANALES = ['presencial' => 'Presencial', 'telefono' => 'Telefónico', 'whatsapp' => 'WhatsApp'];
    public const ENTREGAS = ['llevar' => 'Llevar', 'mesa' => 'Mesa', 'delivery' => 'Delivery'];
    public const METODOS = ['efectivo' => 'Efectivo', 'qr' => 'QR', 'mixto' => 'Mixto'];

    /** Pedidos que cuentan como venta: cobrados y no anulados (los anulados se devolvieron, RF-02.5). */
    public function scopeVendidos($consulta)
    {
        return $consulta->where($this->qualifyColumn('pagado'), true)->where($this->qualifyColumn('estado'), '!=', 'anulado');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'pedido_id');
    }

    /** Billetes y monedas que entregó el cliente al pagar en efectivo, de mayor a menor. */
    public function billetes(): HasMany
    {
        return $this->hasMany(BilleteRecibido::class, 'pedido_id')->orderByDesc('denominacion');
    }

    /** La caja en la que se cobró. */
    public function arqueo(): BelongsTo
    {
        return $this->belongsTo(ArqueoCaja::class, 'arqueo_caja_id');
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
