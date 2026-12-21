<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * Las cuentas de funcionamiento (2.1…) del año cuyo compromiso proyectado
 * a diciembre pasa su definitivo (generarIndicadorTraslado() de la legacy).
 * El definitivo es el de los movimientos de la vigencia; los compromisos
 * netos son los de los meses completos. Con el año cerrado no se proyecta;
 * si no, hacen falta cuatro meses con movimiento. Solo salen las cuentas
 * con saldo proyectado negativo, por código (la legacy, en el orden en que
 * la base devolvía los registros).
 */
final class NecesidadTraslado
{
    private const DEFINITIVO = ['INICIAL' => 1, 'ADICION' => 1, 'REDUCCION' => -1, 'CREDITO' => 1, 'CONTRACREDITO' => -1];

    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return list<array{codigo: string, nombre: string, definitivo: float, compromisos_actuales: float, compromisos_proyectados: float, compromiso_proyectado: float, saldo_proyectado: float, necesidad: string}>
     */
    public static function calcular(array $registros, PeriodoPrediccion $periodo): array
    {
        if ($periodo->ultimoMes < 1) {
            return [];
        }
        $cuentas = [];
        foreach ($registros as $registro) {
            if (! str_starts_with($registro->cuenta, '2.1') || (int) $registro->vigencia !== $periodo->anio) {
                continue;
            }
            $cuentas[$registro->cuenta] ??= ['nombre' => $registro->nombreCuenta, 'definitivo' => 0.0, 'compromisos' => []];
            if (isset(self::DEFINITIVO[$registro->movimiento])) {
                $cuentas[$registro->cuenta]['definitivo'] += self::DEFINITIVO[$registro->movimiento] * $registro->valor;
            }
            $neto = $registro->compromisoNeto();
            $mes = $periodo->mesDe($registro);
            if ($neto !== null && $mes !== null) {
                $cuentas[$registro->cuenta]['compromisos'][$mes] = ($cuentas[$registro->cuenta]['compromisos'][$mes] ?? 0.0) + $neto;
            }
        }

        $resultado = [];
        foreach ($cuentas as $codigo => $cuenta) {
            $mensual = [];
            $conMovimiento = 0;
            for ($mes = 1; $mes <= $periodo->ultimoMes; $mes++) {
                $mensual[] = $valor = $cuenta['compromisos'][$mes] ?? 0.0;
                $conMovimiento += abs($valor) > 0.01 ? 1 : 0;
            }
            $actuales = array_sum($mensual);
            $proyectados = 0.0;
            if ($periodo->ultimoMes < 12) {
                if ($conMovimiento < 4) {
                    continue;
                }
                $futuro = Regresion::predecir(Regresion::meses($periodo->ultimoMes), $mensual, array_map(fn (int $mes): array => [$mes], $periodo->mesesPorProyectar()));
                if ($futuro === null) {
                    continue;
                }
                $proyectados = Regresion::sumaPositiva($futuro);
            }
            $saldo = $cuenta['definitivo'] - ($actuales + $proyectados);
            if ($saldo >= 0) {
                continue;
            }
            $resultado[] = [
                'codigo' => (string) $codigo,
                'nombre' => $cuenta['nombre'],
                'definitivo' => round($cuenta['definitivo'], 2),
                'compromisos_actuales' => round($actuales, 2),
                'compromisos_proyectados' => round($proyectados, 2),
                'compromiso_proyectado' => round($actuales + $proyectados, 2),
                'saldo_proyectado' => round($saldo, 2),
                'necesidad' => 'Necesita traslado',
            ];
        }

        usort($resultado, fn (array $a, array $b): int => strcmp($a['codigo'], $b['codigo']));

        return $resultado;
    }
}
