<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

/**
 * El resumen que dibujan las gráficas descriptivas, sobre los movimientos
 * con fecha (EjecucionCuentasOrdenar::generarResumenGraficasGastos() de la
 * legacy):
 * - `gastos`: los totales del rango;
 * - `fuentes`: definitivo y compromisos por fuente, por código (la legacy,
 *   en el orden en que la base devolvía los registros);
 * - `mensual`: los totales de cada mes del rango. Cada mes lleva todo el
 *   inicial, como la legacy, y su definitivo es el acumulado: empieza en el
 *   inicial y suma las modificaciones de cada mes (si el acumulado vuelve a
 *   cero, se reinicia con el inicial). Los saldos y porcentajes del mes se
 *   quedan con el definitivo del mes (inicial más las modificaciones de ese
 *   mes), calculados antes de cambiarlo por el acumulado, como en la legacy;
 * - `compromisos_fuentes`: compromisos netos por fuente y mes, `aaaa-mm`.
 *
 * Diferencia deliberada: los porcentajes son números (la legacy mandaba
 * "52%" en el total y números por fuente).
 */
final class GraficasEjecucion
{
    private const COLUMNAS = [
        'INICIAL' => 'inicial',
        'ADICION' => 'adicion',
        'REDUCCION' => 'reduccion',
        'CREDITO' => 'credito',
        'CONTRACREDITO' => 'contracredito',
        'DISPONIBILIDAD' => 'disponibilidad',
        'DISPONIBILIDAD_LIBERADA' => 'disponibilidad_liberada',
        'COMPROMISO' => 'compromisos',
        'COMPROMISO_LIBERADO' => 'compromisos_liberados',
        'OBLIGACION' => 'obligacion',
        'EGRESO' => 'pagos',
        'EGRESO_NOMINA' => 'pagos',
    ];

    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return array{gastos: array<string, float>, fuentes: list<array<string, string|float>>, mensual: list<array{mes: string, nombre: string, fecha_inicial: string, fecha_final: string, gastos: array<string, float>}>, compromisos_fuentes: array<string, array<string, float>>}
     */
    public static function construir(array $registros, string $fechaInicial, string $fechaFinal): array
    {
        return [
            'gastos' => self::resumen($registros),
            'fuentes' => self::fuentes($registros),
            'mensual' => self::mensual($registros, $fechaInicial, $fechaFinal),
            'compromisos_fuentes' => self::compromisosFuentes($registros),
        ];
    }

    /**
     * @param  iterable<RegistroEjecucion>  $registros
     * @return array<string, float>
     */
    public static function resumen(iterable $registros): array
    {
        $resumen = array_fill_keys(['inicial', 'adicion', 'reduccion', 'credito', 'contracredito', 'disponibilidad', 'disponibilidad_liberada', 'compromisos', 'compromisos_liberados', 'obligacion', 'pagos'], 0.0);
        foreach ($registros as $registro) {
            $columna = self::COLUMNAS[$registro->movimiento] ?? null;
            if ($columna !== null) {
                $resumen[$columna] += round($registro->valor, 2);
            }
        }
        $resumen['definitivo'] = $resumen['inicial'] + $resumen['adicion'] - $resumen['reduccion'] + $resumen['credito'] - $resumen['contracredito'];

        return self::saldos($resumen);
    }

    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return list<array<string, string|float>>
     */
    public static function fuentes(array $registros): array
    {
        $fuentes = [];
        foreach ($registros as $registro) {
            if ($registro->fuente === '') {
                continue;
            }
            $fuentes[$registro->fuente] ??= [
                'codigo' => $registro->fuente, 'nombre' => $registro->nombreFuente,
                'inicial' => 0.0, 'adicion' => 0.0, 'reduccion' => 0.0, 'credito' => 0.0, 'contracredito' => 0.0, 'compromisos' => 0.0, 'compromisos_liberados' => 0.0,
            ];
            $columna = self::COLUMNAS[$registro->movimiento] ?? null;
            if ($columna !== null && array_key_exists($columna, $fuentes[$registro->fuente])) {
                $fuentes[$registro->fuente][$columna] += round($registro->valor, 2);
            }
        }

        ksort($fuentes, SORT_STRING);

        return array_values(array_map(function (array $fuente): array {
            $fuente['definitivo'] = $fuente['inicial'] + $fuente['adicion'] - $fuente['reduccion'] + $fuente['credito'] - $fuente['contracredito'];
            $fuente['compromisos_actual'] = $fuente['compromisos'] - $fuente['compromisos_liberados'];
            $fuente['saldo_por_comprometer'] = $fuente['definitivo'] - $fuente['compromisos_actual'];
            $fuente['porcentaje_ejecucion'] = $fuente['definitivo'] > 0 ? round($fuente['compromisos_actual'] / $fuente['definitivo'] * 100, 2) : 0.0;

            return $fuente;
        }, $fuentes));
    }

    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return list<array{mes: string, nombre: string, fecha_inicial: string, fecha_final: string, gastos: array<string, float>}>
     */
    public static function mensual(array $registros, string $fechaInicial, string $fechaFinal): array
    {
        $meses = [];
        $acumulado = 0.0;
        foreach (MesesEjecucion::entre($fechaInicial, $fechaFinal) as $mes) {
            $gastos = self::resumen(array_filter(
                $registros,
                fn (RegistroEjecucion $registro): bool => $registro->movimiento === 'INICIAL'
                    || ($registro->fecha >= $mes['fecha_inicial'] && $registro->fecha <= $mes['fecha_final']),
            ));
            if ($acumulado == 0) {
                $acumulado = $gastos['inicial'];
            }
            $acumulado += $gastos['adicion'] - $gastos['reduccion'] + $gastos['credito'] - $gastos['contracredito'];
            $gastos['definitivo'] = $acumulado;
            $meses[] = $mes + ['gastos' => $gastos];
        }

        return $meses;
    }

    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return array<string, array<string, float>>
     */
    public static function compromisosFuentes(array $registros): array
    {
        $compromisos = [];
        foreach ($registros as $registro) {
            $neto = $registro->compromisoNeto();
            if ($neto === null || $registro->fecha === '' || $registro->fuente === '') {
                continue;
            }
            $compromisos[$registro->fuente][$registro->mes()] = ($compromisos[$registro->fuente][$registro->mes()] ?? 0.0) + $neto;
        }

        return $compromisos;
    }

    /**
     * @param  array<string, float>  $resumen
     * @return array<string, float>
     */
    private static function saldos(array $resumen): array
    {
        $resumen['disponibilidad_actual'] = $resumen['disponibilidad'] - $resumen['disponibilidad_liberada'];
        $resumen['compromisos_actual'] = $resumen['compromisos'] - $resumen['compromisos_liberados'];
        $resumen['saldo_por_apropiar'] = $resumen['definitivo'] - $resumen['disponibilidad_actual'];
        $resumen['saldo_por_comprometer'] = $resumen['definitivo'] - $resumen['compromisos_actual'];
        $resumen['saldo_por_obligar'] = $resumen['compromisos_actual'] - $resumen['obligacion'];
        $resumen['saldo_por_pagar'] = $resumen['obligacion'] - $resumen['pagos'];
        $resumen['porcentaje_ejecucion'] = $resumen['definitivo'] > 0 ? round(round($resumen['compromisos_actual'] / $resumen['definitivo'], 2) * 100, 2) : 0.0;
        $resumen['porcentaje_pagos'] = $resumen['definitivo'] > 0 ? round(round($resumen['pagos'] / $resumen['definitivo'], 2) * 100, 2) : 0.0;

        return $resumen;
    }
}
