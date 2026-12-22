<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;

/**
 * El resumen y los meses de las gráficas (generarResumenGraficasIngresos() de
 * la legacy). El definitivo de cada mes es el acumulado: el inicial más las
 * modificaciones hasta ese mes.
 */
final class GraficasIngresos
{
    /**
     * Las fuentes del Sistema General de Participaciones, las que se
     * proyectan. Las reservas no entran al pronóstico, como en la legacy: son
     * recursos del año anterior que se registran una sola vez.
     */
    public const string SGP = '1.2.4';

    /**
     * @param  array{total: list<MovimientoIngreso>, meses: list<array{mes: string, nombre: string, movimientos: list<MovimientoIngreso>}>}  $leido
     * @return array{resumen: array<string, float>, mensual: list<array{mes: string, nombre: string, adicion: float, reduccion: float, definitivo: float, recaudo: float, recaudo_sgp: float}>}
     */
    public static function construir(array $leido): array
    {
        $total = self::sumar($leido['total']);
        $definitivo = $total->inicial;
        $mensual = [];
        foreach ($leido['meses'] as $mes) {
            $valores = self::sumar($mes['movimientos']);
            $definitivo += $valores->adicion - $valores->reduccion;
            $mensual[] = [
                'mes' => $mes['mes'],
                'nombre' => $mes['nombre'],
                'adicion' => round($valores->adicion, 2),
                'reduccion' => round($valores->reduccion, 2),
                'definitivo' => round($definitivo, 2),
                'recaudo' => round($valores->recaudo, 2),
                'recaudo_sgp' => round(self::sumar(array_filter(
                    $mes['movimientos'],
                    static fn (MovimientoIngreso $movimiento): bool => str_starts_with(trim($movimiento->fuente), self::SGP) && $movimiento->origen !== 'reservas',
                ))->recaudo, 2),
            ];
        }

        return ['resumen' => (new ValoresPeriodo($total))->pantalla(), 'mensual' => $mensual];
    }

    /**
     * @param  array<MovimientoIngreso>  $movimientos
     */
    private static function sumar(array $movimientos): ValoresIngresos
    {
        return array_reduce($movimientos, static fn (ValoresIngresos $total, MovimientoIngreso $movimiento): ValoresIngresos => $total->mas($movimiento->valores()), new ValoresIngresos());
    }
}
