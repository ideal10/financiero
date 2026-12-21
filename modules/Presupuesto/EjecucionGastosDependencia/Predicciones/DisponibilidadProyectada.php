<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * Cuánto quedaría por apropiar al cierre del año si las disponibilidades
 * siguen su ritmo (generarDisponibilidadProyectada() de la legacy).
 *
 * Se conservan de la legacy: solo cuenta las fuentes 1.2.1.0.00 y
 * 1.2.4.3.03; el definitivo suma todos los movimientos leídos hasta el
 * último mes completo, también los de años anteriores del rango; se
 * proyecta con cuatro meses completos o más, tengan o no movimiento.
 */
final class DisponibilidadProyectada
{
    public const FUENTES = ['1.2.1.0.00', '1.2.4.3.03'];

    private const DEFINITIVO = ['INICIAL' => 1, 'ADICION' => 1, 'REDUCCION' => -1, 'CREDITO' => 1, 'CONTRACREDITO' => -1];

    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return array{vigencia: int, definitivo: float, disponibilidad_actual: float, disponibilidad_proyectada: float, total_disponibilidad_proyectada: float, saldo_por_apropiar_actual: float, saldo_por_apropiar_proyectado: float}|null
     */
    public static function calcular(array $registros, PeriodoPrediccion $periodo): ?array
    {
        if ($periodo->ultimoMes < 1) {
            return null;
        }
        $hasta = $periodo->mes($periodo->ultimoMes);
        $definitivo = 0.0;
        $mensual = [];
        foreach ($registros as $registro) {
            if (! in_array($registro->fuente, self::FUENTES, true) || $registro->fecha === '' || $registro->mes() > $hasta) {
                continue;
            }
            $definitivo += (self::DEFINITIVO[$registro->movimiento] ?? 0) * $registro->valor;
            $signo = match ($registro->movimiento) {
                'DISPONIBILIDAD' => 1,
                'DISPONIBILIDAD_LIBERADA' => -1,
                default => 0,
            };
            $mensual[$registro->mes()] = ($mensual[$registro->mes()] ?? 0.0) + $signo * $registro->valor;
        }
        $disponibilidades = array_map(fn (int $mes): float => $mensual[$periodo->mes($mes)] ?? 0.0, range(1, $periodo->ultimoMes));
        $actual = array_sum($disponibilidades);
        $proyectada = 0.0;
        if ($periodo->ultimoMes < 12 && $periodo->ultimoMes >= 4) {
            $futuro = Regresion::predecir(Regresion::meses($periodo->ultimoMes), $disponibilidades, array_map(fn (int $mes): array => [$mes], $periodo->mesesPorProyectar()));
            $proyectada = $futuro === null ? 0.0 : Regresion::sumaPositiva($futuro);
        }

        return [
            'vigencia' => $periodo->anio,
            'definitivo' => $definitivo,
            'disponibilidad_actual' => $actual,
            'disponibilidad_proyectada' => $proyectada,
            'total_disponibilidad_proyectada' => $actual + $proyectada,
            'saldo_por_apropiar_actual' => $definitivo - $actual,
            'saldo_por_apropiar_proyectado' => $definitivo - ($actual + $proyectada),
        ];
    }
}
