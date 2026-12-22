<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

use DateTimeImmutable;
use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\Regresion;

/**
 * El recaudo del SGP que se espera de aquí a diciembre
 * (generarGraficasPredictivas() de la legacy): una regresión lineal sobre los
 * meses del rango, con el número del mes y si cierra trimestre. Se proyecta
 * hasta diciembre del año de la fecha final.
 *
 * Peculiaridades que se conservan:
 * - pide cuatro meses y ninguna proyección es negativa;
 * - el mes en curso no entrena el modelo: se proyecta entero, y de él solo
 *   falta lo proyectado menos lo ya recaudado;
 * - un mes cortado por la fecha final que no es el mes en curso cuenta como
 *   completo.
 */
final class PronosticoSgp
{
    private const int MESES_MINIMOS = 4;

    /**
     * @param  list<array{mes: string, nombre: string, recaudo_sgp: float}>  $mensual
     * @return array{disponible: bool, mensaje: string, anio: int, historicos: list<array{nombre: string, valor: float}>, proyectados: list<array{nombre: string, valor: float, recaudado: float, pendiente: float}>, total_historico: float, total_proyectado: float, total: float}
     */
    public static function construir(array $mensual, DateTimeImmutable $hoy): array
    {
        $ultimo = end($mensual);
        $anio = $ultimo === false ? (int) $hoy->format('Y') : (int) substr($ultimo['mes'], 0, 4);
        $enCurso = $ultimo !== false && $ultimo['mes'] === $hoy->format('Y-m') && $hoy->format('Y-m-d') < $hoy->format('Y-m-t');
        $recaudadoMes = $enCurso ? $ultimo['recaudo_sgp'] : 0.0;
        $completos = $enCurso ? array_slice($mensual, 0, -1) : $mensual;
        $historico = round(array_sum(array_column($mensual, 'recaudo_sgp')), 2);
        $respuesta = [
            'disponible' => false,
            'mensaje' => 'Se necesitan al menos cuatro meses completos en el rango de fechas para proyectar.',
            'anio' => $anio,
            'historicos' => array_map(static fn (array $mes): array => ['nombre' => $mes['nombre'], 'valor' => $mes['recaudo_sgp']], $completos),
            'proyectados' => [],
            'total_historico' => $historico,
            'total_proyectado' => 0.0,
            'total' => $historico,
        ];
        if (count($completos) < self::MESES_MINIMOS || $ultimo === false) {
            return $respuesta;
        }

        $muestra = static fn (int $mes): array => [$mes, $mes % 3 === 0 ? 1 : 0];
        $numero = (int) substr($ultimo['mes'], 5, 2);
        $desde = $enCurso ? $numero : $numero + 1;
        $futuros = $desde > 12 ? [] : range($desde, 12);
        $predicciones = Regresion::predecir(
            array_map(static fn (array $mes): array => $muestra((int) substr($mes['mes'], 5, 2)), $completos),
            array_column($completos, 'recaudo_sgp'),
            array_map($muestra, $futuros),
        );
        if ($predicciones === null) {
            return ['mensaje' => 'Los meses del rango no alcanzan para proyectar.'] + $respuesta;
        }
        foreach ($futuros as $i => $mes) {
            $valor = round(max(0.0, $predicciones[$i]), 2);
            $recaudado = $enCurso && $i === 0 ? $recaudadoMes : 0.0;
            $respuesta['proyectados'][] = [
                'nombre' => MesesEjecucion::nombre($mes),
                'valor' => $valor,
                'recaudado' => $recaudado,
                'pendiente' => round(max(0.0, $valor - $recaudado), 2),
            ];
        }
        $proyectado = round(array_sum(array_column($respuesta['proyectados'], 'pendiente')), 2);

        return ['disponible' => true, 'mensaje' => '', 'total_proyectado' => $proyectado, 'total' => round($historico + $proyectado, 2)] + $respuesta;
    }
}
