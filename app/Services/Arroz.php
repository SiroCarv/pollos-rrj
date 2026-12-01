<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Aviso de arroz agotado (SCRUM-34, RF-03.3, CU-15): mientras está marcado, el tiempo de espera estimado de los
 * pedidos nuevos es de 30 minutos. Es un aviso de la noche, no un dato del negocio: se guarda en la caché del
 * sistema (tabla `cache`) hasta que cocina lo desmarca. Cada pedido guarda su propio tiempo de espera.
 */
class Arroz
{
    public const ESPERA_AGOTADO_MIN = 30;

    private const CLAVE = 'arroz_agotado';

    public static function agotado(): bool
    {
        return (bool) Cache::get(self::CLAVE, false);
    }

    public static function marcar(bool $agotado): void
    {
        $agotado ? Cache::forever(self::CLAVE, true) : Cache::forget(self::CLAVE);
    }

    /** Minutos de espera para un pedido que entra ahora, o null si no hay aviso. */
    public static function esperaMin(): ?int
    {
        return self::agotado() ? self::ESPERA_AGOTADO_MIN : null;
    }

    /** Estado del aviso tal como lo recibe la app. */
    public static function estado(): array
    {
        return ['arroz_agotado' => self::agotado(), 'espera_min' => self::esperaMin()];
    }
}
