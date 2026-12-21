<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * Todas las gráficas predictivas de la ejecución por dependencia, sobre los
 * mismos registros que las descriptivas.
 */
final class PrediccionesEjecucion
{
    /**
     * @param  list<RegistroEjecucion>  $registros
     * @param  list<array{mes: string, fuente: string, recaudo: float}>  $recaudos
     * @param  array{fuentes: list<array<string, mixed>>, compromisos_fuentes: array<string, array<string, float>>}  $graficas  GraficasEjecucion::construir()
     * @return array<string, mixed>
     */
    public static function construir(array $registros, array $recaudos, array $graficas, PeriodoPrediccion $periodo): array
    {
        $escenarios = EscenariosRecaudo::calcular($recaudos, $graficas['compromisos_fuentes']);

        return [
            'vigencia' => $periodo->anio,
            'ultimo_mes' => $periodo->ultimoMes,
            'tendencia' => TendenciaPredictiva::calcular($registros, $graficas['fuentes'], $periodo),
            'agotamiento' => AgotamientoFuentes::calcular($registros, $graficas['fuentes'], $periodo),
            'desequilibrio' => DesequilibrioRecaudo::calcular($recaudos, $graficas['compromisos_fuentes'], $periodo),
            'traslados' => NecesidadTraslado::calcular($registros, $periodo),
            'retrasos' => RetrasoPagos::calcular($registros, $graficas['fuentes'], $periodo),
            'escenarios_reduccion' => $escenarios['reduccion'],
            'escenarios_aumento' => $escenarios['aumento'],
            'anomalias' => AnomaliasEjecucion::calcular($registros, $periodo),
            'pagos_pendientes' => PagosPendientes::calcular($registros, $periodo),
            'disponibilidad' => DisponibilidadProyectada::calcular($registros, $periodo),
            'meses_criticos' => MesesCriticos::calcular($registros, $periodo),
        ];
    }
}
