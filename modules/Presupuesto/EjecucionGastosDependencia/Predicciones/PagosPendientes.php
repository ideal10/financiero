<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * Lo que quedaría obligado sin pagar al cierre del año
 * (generarPagosPendientes() de la legacy): obligaciones y pagos de todos
 * los meses completos del año por su fecha, de cualquier vigencia, proyectados a diciembre. Hacen falta cuatro
 * meses con obligaciones y cuatro con pagos; si no, null.
 */
final class PagosPendientes
{
    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return array{vigencia: int, obligaciones_actuales: float, pagos_actuales: float, obligaciones_proyectadas: float, pagos_proyectados: float, total_obligaciones_proyectadas: float, total_pagos_proyectados: float, pagos_pendientes: float}|null
     */
    public static function calcular(array $registros, PeriodoPrediccion $periodo): ?array
    {
        if ($periodo->ultimoMes < 1) {
            return null;
        }
        $obligaciones = $pagos = array_fill(1, $periodo->ultimoMes, 0.0);
        foreach ($registros as $registro) {
            $mes = $periodo->mesDe($registro);
            if ($mes === null) {
                continue;
            }
            if ($registro->movimiento === 'OBLIGACION') {
                $obligaciones[$mes] += $registro->valor;
            } elseif ($registro->esPago()) {
                $pagos[$mes] += $registro->valor;
            }
        }
        $conValor = fn (array $valores): int => count(array_filter($valores, fn (float $valor): bool => $valor != 0));
        if ($conValor($obligaciones) < 4 || $conValor($pagos) < 4) {
            return null;
        }
        $muestras = Regresion::meses($periodo->ultimoMes);
        $futuros = array_map(fn (int $mes): array => [$mes], $periodo->mesesPorProyectar());
        $obligacionesFuturas = Regresion::predecir($muestras, array_values($obligaciones), $futuros);
        $pagosFuturos = Regresion::predecir($muestras, array_values($pagos), $futuros);
        if ($obligacionesFuturas === null || $pagosFuturos === null) {
            return null;
        }
        $obligacionesProyectadas = Regresion::sumaPositiva($obligacionesFuturas);
        $pagosProyectados = Regresion::sumaPositiva($pagosFuturos);
        $totalObligaciones = array_sum($obligaciones) + $obligacionesProyectadas;
        $totalPagos = array_sum($pagos) + $pagosProyectados;

        return [
            'vigencia' => $periodo->anio,
            'obligaciones_actuales' => array_sum($obligaciones),
            'pagos_actuales' => array_sum($pagos),
            'obligaciones_proyectadas' => $obligacionesProyectadas,
            'pagos_proyectados' => $pagosProyectados,
            'total_obligaciones_proyectadas' => $totalObligaciones,
            'total_pagos_proyectados' => $totalPagos,
            'pagos_pendientes' => $totalObligaciones - $totalPagos,
        ];
    }
}
