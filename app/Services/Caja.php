<?php

namespace App\Services;

use App\Models\ArqueoCaja;
use App\Models\Usuario;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Apertura y cierre de caja (CU-03, SCRUM-41, 43 y 47). La usan la API de la app y el panel web.
 *
 * Las denominaciones se identifican por su valor en centavos (20000 = Bs 200, 50 = Bs 0,50) y las cuentas
 * se hacen en centavos para que no haya errores de redondeo.
 */
class Caja
{
    public const DENOMINACIONES = [20000, 10000, 5000, 2000, 1000, 500, 200, 100, 50, 20];

    private const CANDADO = 'caja';

    /**
     * Ejecuta algo mientras nadie más abre, cierra o vende: así no se abren dos cajas a la vez
     * ni queda una venta fuera del arqueo.
     */
    public static function conCandado(callable $accion): mixed
    {
        return Cache::lock(self::CANDADO, 15)->block(10, $accion);
    }

    public static function etiqueta(int $centavos): string
    {
        return $centavos >= 100 ? 'Bs ' . intdiv($centavos, 100) : 'Bs 0,' . str_pad((string) $centavos, 2, '0', STR_PAD_LEFT);
    }

    /** Reglas de validación del conteo: {"20000": 1, "5000": 2, ...} */
    public static function reglasConteo(): array
    {
        return [
            'conteo'   => ['present', 'array:' . implode(',', self::DENOMINACIONES)],
            'conteo.*' => ['nullable', 'integer', 'min:0', 'max:5000'],
        ];
    }

    public static function mensajesConteo(): array
    {
        return [
            'conteo.present'  => 'Anote cuántos billetes y monedas hay de cada denominación.',
            'conteo.array'    => 'El conteo tiene una denominación que no existe.',
            'conteo.*.integer' => 'Las cantidades deben ser números enteros.',
            'conteo.*.min'    => 'Las cantidades no pueden ser negativas.',
            'conteo.*.max'    => 'La cantidad es demasiado grande.',
        ];
    }

    /** Total en bolivianos de un conteo. */
    public static function totalConteo(array $conteo): float
    {
        $centavos = 0;
        foreach (self::DENOMINACIONES as $d) {
            $centavos += $d * (int) ($conteo[$d] ?? 0);
        }

        return $centavos / 100;
    }

    /** Abre una caja nueva con lo que se contó. Falla si ya hay una abierta. */
    public function abrir(Usuario $usuario, array $conteo, ?string $observaciones = null): ArqueoCaja
    {
        return self::conCandado(function () use ($usuario, $conteo, $observaciones) {
            if (ArqueoCaja::abierta()) {
                throw ValidationException::withMessages(['conteo' => 'Ya hay una caja abierta. Ciérrela antes de abrir otra.']);
            }

            return DB::transaction(function () use ($usuario, $conteo, $observaciones) {
                $ahora = now();
                $caja = ArqueoCaja::create([
                    'usuario_id'          => $usuario->id,
                    'fecha_trabajo'       => Jornada::fechaTrabajo($ahora)->toDateString(),
                    'estado'              => ArqueoCaja::ABIERTA,
                    'fecha_hora_apertura' => $ahora,
                    'caja_inicial'        => self::totalConteo($conteo),
                    'observaciones'       => $observaciones,
                ]);
                $this->guardarConteo($caja, 'apertura', $conteo);

                return $caja;
            });
        });
    }

    /**
     * Lo que el sistema registró en una caja.
     *
     * El motoquero cobra en la puerta su tarifa en efectivo, así que ese efectivo no entra a la caja
     * (en un pago mixto solo entra el efectivo que supera la tarifa). Lo que se paga por QR sí incluye
     * el delivery, y la parte de delivery pagada por QR es la que la propietaria transfiere al motoquero.
     */
    public function movimientos(ArqueoCaja $caja): array
    {
        $efectivo = $qr = $deliveryQr = 0;

        // Los pedidos anulados no suman: ese dinero se devolvió al cliente (SCRUM-46).
        foreach ($caja->pedidos()->vendidos()->get() as $p) {
            $total = $this->centavos($p->total);
            $moto = $this->centavos($p->costo_delivery);

            if ($p->metodo_pago === 'efectivo') {
                $efectivo += $total - $moto;
            } elseif ($p->metodo_pago === 'qr') {
                $qr += $total;
                $deliveryQr += $moto;
            } else {   // mixto
                $enMano = $this->centavos($p->monto_efectivo);
                $efectivo += max(0, $enMano - $moto);
                $qr += $this->centavos($p->monto_qr);
                $deliveryQr += max(0, $moto - $enMano);
            }
        }

        $inicial = $this->centavos($caja->caja_inicial);

        return [
            'saldo_inicial'     => $inicial / 100,
            'ingresos_efectivo' => $efectivo / 100,
            'ingresos_qr'       => $qr / 100,
            'delivery_qr'       => $deliveryQr / 100,
            'total_recaudado'   => ($efectivo + $qr) / 100,
            'saldo_neto'        => ($inicial + $efectivo + $qr) / 100,
            'efectivo_esperado' => ($inicial + $efectivo) / 100,
        ];
    }

    /** Resumen del arqueo con lo que se contó (CU-03, pasos 4 a 6). No guarda nada. */
    public function arqueo(ArqueoCaja $caja, array $conteo, float $qrEnCuenta): array
    {
        $m = $this->movimientos($caja);
        $contado = self::totalConteo($conteo);
        $difEfectivo = round($contado - $m['efectivo_esperado'], 2);
        $difQr = round($qrEnCuenta - $m['ingresos_qr'], 2);

        return $this->identificacion($caja) + $m + [
            'efectivo_contado'    => $contado,
            'diferencia_efectivo' => $difEfectivo,
            'resultado_efectivo'  => self::resultado($difEfectivo),
            'qr_en_cuenta'        => round($qrEnCuenta, 2),
            'diferencia_qr'       => $difQr,
            'resultado_qr'        => self::resultado($difQr),
        ];
    }

    /** Verdadero si el efectivo y el QR cuadran los dos, sin ninguna diferencia. */
    public static function cuadra(array $arqueo): bool
    {
        return $arqueo['resultado_efectivo'] === 'cuadra' && $arqueo['resultado_qr'] === 'cuadra';
    }

    /**
     * Cierra la caja y guarda el arqueo con las ventas que tiene en ese momento (SCRUM-56).
     * Solo se cierra si cuadra. Si no cuadra, únicamente la propietaria puede cerrarla, escribiendo el motivo.
     */
    public function cerrar(ArqueoCaja $caja, Usuario $usuario, array $conteo, float $qrEnCuenta, ?string $observaciones = null): array
    {
        return self::conCandado(function () use ($caja, $usuario, $conteo, $qrEnCuenta, $observaciones) {
            $caja = $caja->fresh();
            if ($caja->estado !== ArqueoCaja::ABIERTA) {
                throw ValidationException::withMessages(['conteo' => 'Esa caja ya fue cerrada.']);
            }

            $r = $this->arqueo($caja, $conteo, $qrEnCuenta);
            $observaciones = trim((string) $observaciones) ?: null;

            if (! self::cuadra($r)) {
                if (! $usuario->tieneRol('Propietaria')) {
                    throw ValidationException::withMessages(['conteo' => 'La caja no cuadra. Vuelva a contar el efectivo y revise el QR; si sigue sin cuadrar, solo la propietaria puede cerrarla.']);
                }
                if ($observaciones === null) {
                    throw ValidationException::withMessages(['observaciones' => 'La caja no cuadra. Para cerrarla escriba el motivo.']);
                }
            }

            DB::transaction(function () use ($caja, $usuario, $conteo, $observaciones, $r) {
                $caja->update([
                    'estado'                 => ArqueoCaja::CERRADA,
                    'fecha_hora_cierre'      => now(),
                    'usuario_cierre_id'      => $usuario->id,
                    'total_efectivo_sistema' => $r['ingresos_efectivo'],
                    'total_qr_sistema'       => $r['ingresos_qr'],
                    'total_delivery_qr'      => $r['delivery_qr'],
                    'total_recaudado'        => $r['total_recaudado'],
                    'saldo_neto'             => $r['saldo_neto'],
                    'efectivo_esperado'      => $r['efectivo_esperado'],
                    'efectivo_contado'       => $r['efectivo_contado'],
                    'qr_en_cuenta'           => $r['qr_en_cuenta'],
                    'diferencia_efectivo'    => $r['diferencia_efectivo'],
                    'diferencia_qr'          => $r['diferencia_qr'],
                    'observaciones'          => $observaciones ?? $caja->observaciones,
                ]);
                $this->guardarConteo($caja, 'cierre', $conteo);
            });

            return $r + $this->datosCierre($caja->fresh());
        });
    }

    public static function resultado(float $diferencia): string
    {
        return abs($diferencia) < 0.005 ? 'cuadra' : ($diferencia < 0 ? 'faltante' : 'sobrante');
    }

    /** Número, fechas y quién abrió. */
    public function identificacion(ArqueoCaja $caja): array
    {
        return [
            'numero'              => $caja->id,
            'fecha_trabajo'       => $caja->fecha_trabajo->toDateString(),
            'abierta_por'         => $caja->usuario?->nombre_completo,
            'fecha_hora_apertura' => $caja->fecha_hora_apertura?->toIso8601String(),
        ];
    }

    public function datosCierre(ArqueoCaja $caja): array
    {
        return [
            'cerrada'           => $caja->estado === ArqueoCaja::CERRADA,
            'cerrada_por'       => $caja->usuarioCierre?->nombre_completo,
            'fecha_hora_cierre' => $caja->fecha_hora_cierre?->toIso8601String(),
            'observaciones'     => $caja->observaciones,
        ];
    }

    private function guardarConteo(ArqueoCaja $caja, string $momento, array $conteo): void
    {
        foreach (self::DENOMINACIONES as $d) {
            $cantidad = (int) ($conteo[$d] ?? 0);
            $caja->conteos()->create([
                'momento'      => $momento,
                'denominacion' => $d / 100,
                'cantidad'     => $cantidad,
                'subtotal'     => ($d * $cantidad) / 100,
            ]);
        }
    }

    private function centavos(mixed $bs): int
    {
        return (int) round(((float) $bs) * 100);
    }
}
