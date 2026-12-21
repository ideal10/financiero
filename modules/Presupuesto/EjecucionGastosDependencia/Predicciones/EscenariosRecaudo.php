<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

/**
 * El balance de recaudo contra compromisos de las fuentes del SGP (1.2.4…)
 * y del ICLD 1.2.1.0.00 si el recaudo baja o sube 5, 10 o 15 %
 * (generarEscenariosReduccionRecaudo() y generarEscenariosAumentoRecaudo()
 * de la legacy). Se conserva que los compromisos solo se leen de las fuentes
 * 1.2.4…, de modo que el ICLD no resta compromisos.
 */
final class EscenariosRecaudo
{
    private const ICLD = '1.2.1.0.00';

    private const SGP = '1.2.4';

    /**
     * @param  list<array{mes: string, fuente: string, recaudo: float}>  $recaudos
     * @param  array<string, array<string, float>>  $compromisosFuentes  GraficasEjecucion::compromisosFuentes()
     * @return array{reduccion: list<array<string, string|float>>, aumento: list<array<string, string|float>>}
     */
    public static function calcular(array $recaudos, array $compromisosFuentes): array
    {
        $recaudoFuentes = [];
        foreach ($recaudos as $recaudo) {
            $codigo = trim($recaudo['fuente']);
            if (str_starts_with($codigo, self::SGP) || $codigo === self::ICLD) {
                $recaudoFuentes[$codigo] = ($recaudoFuentes[$codigo] ?? 0.0) + $recaudo['recaudo'];
            }
        }
        $compromisos = [];
        foreach ($compromisosFuentes as $codigo => $meses) {
            if (str_starts_with(trim((string) $codigo), self::SGP)) {
                $compromisos[trim((string) $codigo)] = array_sum($meses);
            }
        }

        $reduccion = [];
        $aumento = [];
        foreach (array_unique(array_merge(array_map('strval', array_keys($recaudoFuentes)), array_map('strval', array_keys($compromisos)))) as $codigo) {
            $recaudo = $recaudoFuentes[$codigo] ?? 0.0;
            $comprometido = $compromisos[$codigo] ?? 0.0;
            $base = ['codigo' => $codigo, 'recaudo_actual' => $recaudo, 'compromisos_actuales' => $comprometido, 'balance_actual' => $recaudo - $comprometido];
            $reduccion[] = $base + ['reduccion_5' => $recaudo * 0.95 - $comprometido, 'reduccion_10' => $recaudo * 0.90 - $comprometido, 'reduccion_15' => $recaudo * 0.85 - $comprometido];
            $aumento[] = $base + ['aumento_5' => $recaudo * 1.05 - $comprometido, 'aumento_10' => $recaudo * 1.10 - $comprometido, 'aumento_15' => $recaudo * 1.15 - $comprometido];
        }

        return ['reduccion' => $reduccion, 'aumento' => $aumento];
    }
}
