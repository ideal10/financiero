<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * Los doce meses del año con sus compromisos (brutos), obligaciones y
 * pagos: los completos como históricos y los demás proyectados
 * (generarMesesCriticos() de la legacy). Se proyecta con cuatro a once
 * meses completos; con menos, los meses proyectados quedan en cero.
 */
final class MesesCriticos
{
    private const CAMPOS = ['COMPROMISO' => 'compromisos', 'OBLIGACION' => 'obligaciones', 'EGRESO' => 'pagos', 'EGRESO_NOMINA' => 'pagos'];

    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return list<array{mes: string, nombre_mes: string, tipo: string, compromisos: float, obligaciones: float, pagos: float}>
     */
    public static function calcular(array $registros, PeriodoPrediccion $periodo): array
    {
        $ultimo = $periodo->ultimoMes;
        if ($ultimo < 1) {
            return [];
        }
        $historicos = array_fill_keys(['compromisos', 'obligaciones', 'pagos'], array_fill(1, $ultimo, 0.0));
        foreach ($registros as $registro) {
            $campo = self::CAMPOS[$registro->movimiento] ?? null;
            $mes = $periodo->mesDe($registro);
            if ($campo !== null && $mes !== null) {
                $historicos[$campo][$mes] += $registro->valor;
            }
        }
        $proyecciones = [];
        if ($ultimo >= 4 && $ultimo < 12) {
            foreach ($historicos as $campo => $valores) {
                $futuro = Regresion::predecir(Regresion::meses($ultimo), array_values($valores), array_map(fn (int $mes): array => [$mes], $periodo->mesesPorProyectar())) ?? [];
                $proyecciones[$campo] = array_combine(array_slice($periodo->mesesPorProyectar(), 0, count($futuro)), array_map(fn (float $v): float => max(0.0, $v), $futuro));
            }
        }

        $meses = [];
        for ($mes = 1; $mes <= 12; $mes++) {
            $historico = $mes <= $ultimo;
            $fila = ['mes' => $periodo->mes($mes), 'nombre_mes' => MesesEjecucion::nombre($mes).' '.$periodo->anio, 'tipo' => $historico ? 'Historico' : 'Proyectado'];
            foreach (['compromisos', 'obligaciones', 'pagos'] as $campo) {
                $fila[$campo] = $historico ? $historicos[$campo][$mes] : ($proyecciones[$campo][$mes] ?? 0.0);
            }
            $meses[] = $fila;
        }

        return $meses;
    }
}
