<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

/**
 * El recaudo contra los compromisos de cada fuente proyectados a diciembre
 * (generarDatosPredictivos() de la legacy). El recaudo se proyecta con el
 * mes y si es fin de trimestre (marzo, junio, septiembre, diciembre); los
 * compromisos netos, con el mes. Hace falta tener cuatro meses con recaudo
 * y cuatro con compromisos. Una brecha negativa es riesgo Alto.
 */
final class DesequilibrioRecaudo
{
    private const TRIMESTRES = [3, 6, 9, 12];

    /**
     * @param  list<array{mes: string, fuente: string, recaudo: float}>  $recaudos
     * @param  array<string, array<string, float>>  $compromisosFuentes  GraficasEjecucion::compromisosFuentes()
     * @return list<array{codigo: string, recaudo_historico: float, compromiso_historico: float, recaudo_proyectado: float, compromiso_proyectado: float, recaudo_estimado: float, compromiso_estimado: float, brecha: float, riesgo: string}>
     */
    public static function calcular(array $recaudos, array $compromisosFuentes, PeriodoPrediccion $periodo): array
    {
        $recaudoFuentes = [];
        foreach ($recaudos as $recaudo) {
            $codigo = trim($recaudo['fuente']);
            $recaudoFuentes[$codigo][$recaudo['mes']] = ($recaudoFuentes[$codigo][$recaudo['mes']] ?? 0.0) + $recaudo['recaudo'];
        }

        $resultado = [];
        foreach (array_unique(array_merge(array_map('strval', array_keys($recaudoFuentes)), array_map('strval', array_keys($compromisosFuentes)))) as $codigo) {
            $fila = self::fuente($codigo, $recaudoFuentes[$codigo] ?? [], $compromisosFuentes[$codigo] ?? [], $periodo);
            if ($fila !== null) {
                $resultado[] = $fila;
            }
        }

        return $resultado;
    }

    /**
     * @param  array<string, float>  $recaudos
     * @param  array<string, float>  $compromisos
     * @return array{codigo: string, recaudo_historico: float, compromiso_historico: float, recaudo_proyectado: float, compromiso_proyectado: float, recaudo_estimado: float, compromiso_estimado: float, brecha: float, riesgo: string}|null
     */
    private static function fuente(string $codigo, array $recaudos, array $compromisos, PeriodoPrediccion $periodo): ?array
    {
        $muestrasRecaudo = $valoresRecaudo = $valoresCompromiso = [];
        $mesesRecaudo = $mesesCompromiso = 0;
        for ($mes = 1; $mes <= $periodo->ultimoMes; $mes++) {
            $recaudo = $recaudos[$periodo->mes($mes)] ?? 0.0;
            $compromiso = $compromisos[$periodo->mes($mes)] ?? 0.0;
            $mesesRecaudo += abs($recaudo) > 0.01 ? 1 : 0;
            $mesesCompromiso += abs($compromiso) > 0.01 ? 1 : 0;
            $muestrasRecaudo[] = [$mes, self::trimestral($mes)];
            $valoresRecaudo[] = $recaudo;
            $valoresCompromiso[] = $compromiso;
        }
        if ($mesesRecaudo < 4 || $mesesCompromiso < 4) {
            return null;
        }
        $futuros = $periodo->mesesPorProyectar();
        $recaudoFuturo = Regresion::predecir($muestrasRecaudo, $valoresRecaudo, array_map(fn (int $mes): array => [$mes, self::trimestral($mes)], $futuros));
        $compromisoFuturo = Regresion::predecir(Regresion::meses($periodo->ultimoMes), $valoresCompromiso, array_map(fn (int $mes): array => [$mes], $futuros));
        if ($recaudoFuturo === null || $compromisoFuturo === null) {
            return null;
        }
        $recaudoHistorico = array_sum($valoresRecaudo);
        $compromisoHistorico = array_sum($valoresCompromiso);
        $recaudoProyectado = Regresion::sumaPositiva($recaudoFuturo);
        $compromisoProyectado = Regresion::sumaPositiva($compromisoFuturo);
        $brecha = ($recaudoHistorico + $recaudoProyectado) - ($compromisoHistorico + $compromisoProyectado);

        return [
            'codigo' => $codigo,
            'recaudo_historico' => round($recaudoHistorico, 2),
            'compromiso_historico' => round($compromisoHistorico, 2),
            'recaudo_proyectado' => round($recaudoProyectado, 2),
            'compromiso_proyectado' => round($compromisoProyectado, 2),
            'recaudo_estimado' => round($recaudoHistorico + $recaudoProyectado, 2),
            'compromiso_estimado' => round($compromisoHistorico + $compromisoProyectado, 2),
            'brecha' => round($brecha, 2),
            'riesgo' => $brecha < 0 ? 'Alto' : 'Sin alerta',
        ];
    }

    private static function trimestral(int $mes): int
    {
        return in_array($mes, self::TRIMESTRES, true) ? 1 : 0;
    }
}
