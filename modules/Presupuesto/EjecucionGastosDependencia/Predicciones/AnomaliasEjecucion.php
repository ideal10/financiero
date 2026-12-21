<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * Los meses en que los compromisos, las obligaciones o los pagos de una
 * fuente se salen de lo usual (generarIndicadorAnomalias() de la legacy):
 * cada mes con movimiento se compara con los demás meses completos del año
 * (los sin movimiento cuentan cero) por su puntaje z con desviación
 * poblacional. Hacen falta cinco meses con movimiento. |z| ≥ 2,5 es baja,
 * ≥ 3 media y ≥ 4 alta. Los compromisos son brutos, sin liberaciones.
 * Van de mayor a menor |z|; los empates, por fuente, tipo y mes (la legacy
 * los dejaba en el orden en que la base devolvía los registros).
 */
final class AnomaliasEjecucion
{
    private const TIPOS = ['COMPROMISO' => 'Compromisos', 'OBLIGACION' => 'Obligaciones', 'EGRESO' => 'Pagos', 'EGRESO_NOMINA' => 'Pagos'];

    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return list<array{codigo: string, nombre: string, tipo: string, mes: string, nombre_mes: string, valor: float, promedio_historico: float, desviacion: float, z_score: float, clasificacion: string}>
     */
    public static function calcular(array $registros, PeriodoPrediccion $periodo): array
    {
        if ($periodo->ultimoMes < 1) {
            return [];
        }
        $meses = array_map($periodo->mes(...), range(1, $periodo->ultimoMes));
        $grupos = [];
        foreach ($registros as $registro) {
            $tipo = self::TIPOS[$registro->movimiento] ?? null;
            if ($tipo === null || $registro->fuente === '' || $registro->fecha === '' || ! in_array($registro->mes(), $meses, true)) {
                continue;
            }
            $clave = $registro->fuente.'|'.$tipo;
            $grupos[$clave] ??= ['codigo' => $registro->fuente, 'nombre' => $registro->nombreFuente, 'tipo' => $tipo, 'meses' => []];
            $grupos[$clave]['meses'][$registro->mes()] = ($grupos[$clave]['meses'][$registro->mes()] ?? 0.0) + $registro->valor;
        }

        $anomalias = [];
        foreach ($grupos as $grupo) {
            if (count($grupo['meses']) < 5) {
                continue;
            }
            foreach ($grupo['meses'] as $mesEvaluado => $valor) {
                $historicos = [];
                foreach ($meses as $mes) {
                    if ($mes !== $mesEvaluado) {
                        $historicos[] = $grupo['meses'][$mes] ?? 0.0;
                    }
                }
                $cantidad = count($historicos);
                if ($cantidad < 2) {
                    continue;
                }
                $promedio = array_sum($historicos) / $cantidad;
                $desviacion = sqrt(array_sum(array_map(fn (float $h): float => ($h - $promedio) ** 2, $historicos)) / $cantidad);
                if ($desviacion == 0) {
                    continue;
                }
                $z = ($valor - $promedio) / $desviacion;
                if (abs($z) < 2.5) {
                    continue;
                }
                $anomalias[] = [
                    'codigo' => $grupo['codigo'],
                    'nombre' => $grupo['nombre'],
                    'tipo' => $grupo['tipo'],
                    'mes' => (string) $mesEvaluado,
                    'nombre_mes' => MesesEjecucion::nombre((int) substr((string) $mesEvaluado, 5, 2)).' '.substr((string) $mesEvaluado, 0, 4),
                    'valor' => $valor,
                    'promedio_historico' => $promedio,
                    'desviacion' => $desviacion,
                    'z_score' => round($z, 2),
                    'clasificacion' => abs($z) >= 4 ? 'Anomalía alta' : (abs($z) >= 3 ? 'Anomalía media' : 'Anomalía baja'),
                ];
            }
        }
        usort($anomalias, fn (array $a, array $b): int => [abs($b['z_score']), $a['codigo'], $a['tipo'], $a['mes']] <=> [abs($a['z_score']), $b['codigo'], $b['tipo'], $b['mes']]);

        return $anomalias;
    }
}
