<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * Las fuentes cuyas obligaciones pueden quedar sin pagar al cierre del año
 * (generarPrediccionRetrasosPagos() de la legacy): obligaciones y pagos
 * de cada mes completo, proyectados a diciembre. Hacen falta cuatro meses
 * con obligaciones y cuatro con pagos. Una brecha proyectada positiva es
 * "Posible retraso". Van por código de fuente (la legacy, en el orden en
 * que la base devolvía los registros).
 */
final class RetrasoPagos
{
    /**
     * @param  list<RegistroEjecucion>  $registros
     * @param  list<array<string, mixed>>  $fuentes  GraficasEjecucion::fuentes(), para los nombres
     * @return list<array{codigo: string, nombre: ?string, obligaciones_actuales: float, pagos_actuales: float, brecha_actual: float, obligaciones_proyectadas: float, pagos_proyectados: float, brecha_proyectada: float, necesidad: string}>
     */
    public static function calcular(array $registros, array $fuentes, PeriodoPrediccion $periodo): array
    {
        $nombres = array_column($fuentes, 'nombre', 'codigo');
        $vacio = $periodo->ultimoMes < 1 ? [] : array_fill(1, $periodo->ultimoMes, 0.0);
        $datos = [];
        foreach ($registros as $registro) {
            $mes = $periodo->mesDe($registro);
            if ($mes === null || ($registro->movimiento !== 'OBLIGACION' && ! $registro->esPago())) {
                continue;
            }
            $datos[$registro->fuente] ??= ['obligaciones' => $vacio, 'pagos' => $vacio];
            $datos[$registro->fuente][$registro->esPago() ? 'pagos' : 'obligaciones'][$mes] += $registro->valor;
        }

        $resultado = [];
        $positivos = fn (array $valores): int => count(array_filter($valores, fn (float $valor): bool => $valor > 0));
        $muestras = Regresion::meses($periodo->ultimoMes);
        $futuros = array_map(fn (int $mes): array => [$mes], $periodo->mesesPorProyectar());
        foreach ($datos as $codigo => $fuente) {
            if ($positivos($fuente['obligaciones']) < 4 || $positivos($fuente['pagos']) < 4) {
                continue;
            }
            $obligacionesFuturas = Regresion::predecir($muestras, array_values($fuente['obligaciones']), $futuros);
            $pagosFuturos = Regresion::predecir($muestras, array_values($fuente['pagos']), $futuros);
            if ($obligacionesFuturas === null || $pagosFuturos === null) {
                continue;
            }
            $obligaciones = array_sum($fuente['obligaciones']);
            $pagos = array_sum($fuente['pagos']);
            $obligacionesProyectadas = Regresion::sumaPositiva($obligacionesFuturas);
            $pagosProyectados = Regresion::sumaPositiva($pagosFuturos);
            $brecha = ($obligaciones - $pagos) + ($obligacionesProyectadas - $pagosProyectados);
            $resultado[] = [
                'codigo' => (string) $codigo,
                'nombre' => isset($nombres[$codigo]) ? (string) $nombres[$codigo] : null,
                'obligaciones_actuales' => $obligaciones,
                'pagos_actuales' => $pagos,
                'brecha_actual' => $obligaciones - $pagos,
                'obligaciones_proyectadas' => $obligacionesProyectadas,
                'pagos_proyectados' => $pagosProyectados,
                'brecha_proyectada' => $brecha,
                'necesidad' => $brecha > 0 ? 'Posible retraso' : 'Sin alerta',
            ];
        }

        usort($resultado, fn (array $a, array $b): int => strcmp($a['codigo'], $b['codigo']));

        return $resultado;
    }
}
