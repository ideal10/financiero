<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use DateTime;
use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * Cuándo se agota el saldo por comprometer de cada fuente al ritmo
 * promedio de compromisos del año (generarFechaAgotamiento() de la legacy).
 *
 * Se conservan de la legacy: cuenta como mes con movimiento cualquiera con
 * un compromiso o una liberación, aunque se anulen; el promedio divide entre
 * todos los meses completos; la fecha es el último día del último mes
 * completo más los meses estimados, con la aritmética de fechas de PHP
 * (30 de abril + 1 mes = 30 de mayo).
 */
final class AgotamientoFuentes
{
    /**
     * @param  list<RegistroEjecucion>  $registros
     * @param  list<array<string, mixed>>  $fuentes  GraficasEjecucion::fuentes()
     * @return list<array{codigo: string, nombre: string, definitivo: float, compromisos_actuales: float, saldo_disponible: float, promedio_mensual: ?float, meses_estimados: ?int, fecha_agotamiento: ?string, disponible: bool}>
     */
    public static function calcular(array $registros, array $fuentes, PeriodoPrediccion $periodo): array
    {
        $mensual = [];
        foreach ($registros as $registro) {
            $neto = $registro->compromisoNeto();
            $mes = $periodo->mesDe($registro);
            if ($neto === null || $mes === null) {
                continue;
            }
            $mensual[$registro->fuente][$mes] = ($mensual[$registro->fuente][$mes] ?? 0.0) + $neto;
        }

        $resultado = [];
        foreach ($fuentes as $fuente) {
            $codigo = (string) $fuente['codigo'];
            $definitivo = (float) $fuente['definitivo'];
            $comprometido = (float) $fuente['compromisos_actual'];
            $saldo = $definitivo - $comprometido;
            $fila = [
                'codigo' => $codigo, 'nombre' => (string) $fuente['nombre'], 'definitivo' => round($definitivo, 2), 'compromisos_actuales' => round($comprometido, 2),
                'saldo_disponible' => round($saldo, 2), 'promedio_mensual' => null, 'meses_estimados' => null, 'fecha_agotamiento' => null, 'disponible' => false,
            ];
            $meses = $mensual[$codigo] ?? [];
            if ($definitivo <= 0 || $saldo <= 0 || count($meses) < 4) {
                $resultado[] = $fila;

                continue;
            }
            $promedio = array_sum($meses) / $periodo->ultimoMes;
            if ($promedio <= 0) {
                $resultado[] = $fila;

                continue;
            }
            $estimados = (int) ceil($saldo / $promedio);
            $fecha = new DateTime($periodo->mes($periodo->ultimoMes).'-01');
            $fecha->modify('last day of this month');
            $fecha->modify('+'.$estimados.' months');
            $resultado[] = array_merge($fila, ['promedio_mensual' => round($promedio, 2), 'meses_estimados' => $estimados, 'fecha_agotamiento' => $fecha->format('Y-m-d'), 'disponible' => true]);
        }

        return $resultado;
    }
}
