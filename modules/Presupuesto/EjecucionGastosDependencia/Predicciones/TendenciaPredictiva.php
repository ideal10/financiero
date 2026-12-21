<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * El compromiso proyectado a diciembre de cada fuente y su riesgo de no
 * ejecutarse (generarGraficasPredictivas() de la legacy): una recta sobre
 * los compromisos netos acumulados de cada mes completo del año, que no
 * baja de lo ya comprometido. Hace falta tener al menos cuatro meses
 * completos, cuatro con movimiento y definitivo. El riesgo sale del saldo
 * proyectado sobre el definitivo: más del 20 % Alto, más del 10 % Medio, si
 * no Bajo.
 */
final class TendenciaPredictiva
{
    /**
     * @param  list<RegistroEjecucion>  $registros
     * @param  list<array<string, mixed>>  $fuentes  GraficasEjecucion::fuentes()
     * @return list<array{codigo: string, nombre: string, definitivo: float, compromisos_actuales: float, compromiso_proyectado: ?float, saldo_proyectado: ?float, porcentaje_proyectado: ?float, disponible: bool, riesgo: string}>
     */
    public static function calcular(array $registros, array $fuentes, PeriodoPrediccion $periodo): array
    {
        $mensual = [];
        foreach ($registros as $registro) {
            $neto = $registro->compromisoNeto();
            $mes = $periodo->mesDe($registro);
            if ($neto === null || $registro->fuente === '' || $mes === null) {
                continue;
            }
            $mensual[$registro->fuente][$mes] = ($mensual[$registro->fuente][$mes] ?? 0.0) + $neto;
        }

        $resultado = [];
        foreach ($fuentes as $fuente) {
            $codigo = (string) $fuente['codigo'];
            $definitivo = (float) $fuente['definitivo'];
            $actuales = (float) $fuente['compromisos_actual'];
            $fila = [
                'codigo' => $codigo, 'nombre' => (string) $fuente['nombre'], 'definitivo' => $definitivo, 'compromisos_actuales' => $actuales,
                'compromiso_proyectado' => null, 'saldo_proyectado' => null, 'porcentaje_proyectado' => null, 'disponible' => false, 'riesgo' => 'No disponible',
            ];
            $resultado[] = self::proyectar($fila, $mensual[$codigo] ?? null, $periodo->ultimoMes);
        }

        return $resultado;
    }

    /**
     * @param  array{codigo: string, nombre: string, definitivo: float, compromisos_actuales: float, compromiso_proyectado: ?float, saldo_proyectado: ?float, porcentaje_proyectado: ?float, disponible: bool, riesgo: string}  $fila
     * @param  array<int, float>|null  $meses
     * @return array{codigo: string, nombre: string, definitivo: float, compromisos_actuales: float, compromiso_proyectado: ?float, saldo_proyectado: ?float, porcentaje_proyectado: ?float, disponible: bool, riesgo: string}
     */
    private static function proyectar(array $fila, ?array $meses, int $ultimoMes): array
    {
        if ($meses === null || $ultimoMes < 4) {
            return $fila;
        }
        $acumulados = [];
        $acumulado = 0.0;
        $conMovimiento = 0;
        for ($mes = 1; $mes <= $ultimoMes; $mes++) {
            $valor = $meses[$mes] ?? 0.0;
            if (abs($valor) > 0.01) {
                $conMovimiento++;
            }
            $acumulado += $valor;
            $acumulados[] = $acumulado;
        }
        $definitivo = $fila['definitivo'];
        if ($conMovimiento < 4 || $definitivo <= 0) {
            return $fila;
        }
        $prediccion = Regresion::predecir(Regresion::meses($ultimoMes), $acumulados, [[12]]);
        if ($prediccion === null) {
            return $fila;
        }
        $proyeccion = max($prediccion[0], $fila['compromisos_actuales']);
        $saldo = $definitivo - $proyeccion;
        $porcentajeSaldo = $saldo / $definitivo * 100;

        return array_merge($fila, [
            'compromiso_proyectado' => round($proyeccion, 2),
            'saldo_proyectado' => round($saldo, 2),
            'porcentaje_proyectado' => round($proyeccion / $definitivo * 100, 2),
            'disponible' => true,
            'riesgo' => $porcentajeSaldo > 20 ? 'Alto' : ($porcentajeSaldo > 10 ? 'Medio' : 'Bajo'),
        ]);
    }
}
