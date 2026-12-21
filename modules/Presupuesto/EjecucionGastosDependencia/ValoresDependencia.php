<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use InvalidArgumentException;

/**
 * Las columnas de un rubro (o de un mayor o un total) de la ejecución por
 * dependencia, separadas en el periodo pedido y el periodo anterior (del 1
 * de enero al día antes de la fecha inicial), como las llevaba la legacy
 * (EjecucionCuentasOrdenar::setTotalyPorcentajes): las disponibilidades y
 * los compromisos van aparte de sus liberaciones.
 *
 * La pantalla y el Excel general muestran el periodo; el Excel detallado,
 * el anterior, el periodo y el total.
 */
final readonly class ValoresDependencia
{
    /** Las columnas que se leen por periodo (el inicial no tiene periodo). */
    public const array COLUMNAS = [
        'adicion', 'reduccion', 'credito', 'contracredito',
        'disponibilidad', 'disponibilidad_liberados',
        'compromisos', 'compromisos_liberados',
        'obligacion', 'pagos',
    ];

    public const string PERIODO = 'periodo';

    public const string ANTERIOR = 'anterior';

    /**
     * @param  array<string, float>  $periodo  por columna de COLUMNAS
     * @param  array<string, float>  $anterior  por columna de COLUMNAS
     */
    private function __construct(public float $inicial, public array $periodo, public array $anterior)
    {
    }

    public static function vacios(): self
    {
        $ceros = array_fill_keys(self::COLUMNAS, 0.0);

        return new self(0.0, $ceros, $ceros);
    }

    /**
     * Estos valores con `$valor` sumado a una columna (`inicial` o una de
     * COLUMNAS) del periodo o del anterior, a dos decimales.
     */
    public function con(string $columna, float $valor, string $periodo = self::PERIODO): self
    {
        if ($columna === 'inicial') {
            return new self(round($this->inicial + $valor, 2), $this->periodo, $this->anterior);
        }
        if (! in_array($columna, self::COLUMNAS, true)) {
            throw new InvalidArgumentException("La columna {$columna} no existe.");
        }
        $periodoNuevo = $this->periodo;
        $anteriorNuevo = $this->anterior;
        if ($periodo === self::ANTERIOR) {
            $anteriorNuevo[$columna] = round($anteriorNuevo[$columna] + $valor, 2);
        } else {
            $periodoNuevo[$columna] = round($periodoNuevo[$columna] + $valor, 2);
        }

        return new self($this->inicial, $periodoNuevo, $anteriorNuevo);
    }

    public function mas(self $otros): self
    {
        $periodo = $this->periodo;
        $anterior = $this->anterior;
        foreach (self::COLUMNAS as $columna) {
            $periodo[$columna] = round($periodo[$columna] + $otros->periodo[$columna], 2);
            $anterior[$columna] = round($anterior[$columna] + $otros->anterior[$columna], 2);
        }

        return new self(round($this->inicial + $otros->inicial, 2), $periodo, $anterior);
    }

    public function definitivo(): float
    {
        return self::definitivoDe($this->inicial, $this->periodo);
    }

    public function definitivoTotal(): float
    {
        return self::definitivoDe($this->inicial, $this->totales());
    }

    /**
     * La suma con la que la legacy dejaba por fuera un rubro: el inicial
     * más los totales (anterior y periodo) de todas las columnas, con las
     * disponibilidades y los compromisos netos de sus liberaciones. Un rubro
     * sale solo si es mayor que cero.
     */
    public function total(): float
    {
        $totales = $this->totales();

        return round(
            $this->inicial + $totales['adicion'] + $totales['reduccion'] + $totales['credito'] + $totales['contracredito']
            + ($totales['disponibilidad'] - $totales['disponibilidad_liberados'])
            + ($totales['compromisos'] - $totales['compromisos_liberados'])
            + $totales['obligacion'] + $totales['pagos'],
            2,
        );
    }

    /**
     * Si la fila va en amarillo, como validarPresupuesto() de la legacy
     * sobre los totales redondeados a pesos: definitivo o saldo por
     * disponer negativo, o más compromisos que disponibilidades, más
     * obligaciones que compromisos o más pagos que obligaciones.
     */
    public function alerta(): bool
    {
        $resumen = $this->resumen();
        $definitivo = round($resumen['definitivo_total']);
        $disponibilidad = round($resumen['disponibilidad_definitivo_total']);
        $compromisos = round($resumen['compromisos_definitivo_total']);
        $obligacion = round($resumen['obligacion_total']);
        $pagos = round($resumen['pagos_total']);
        $saldo = round($resumen['definitivo_total'] - $resumen['disponibilidad_definitivo_total']);

        return $definitivo < 0 || $saldo < 0 || $compromisos > $disponibilidad || $obligacion > $compromisos || $pagos > $obligacion;
    }

    /**
     * Las columnas de la pantalla y del Excel general: las del periodo, con
     * sus saldos y porcentajes.
     *
     * @return array{inicial: float, adicion: float, reduccion: float, credito: float, contracredito: float, definitivo: float, disponibilidad: float, compromisos: float, porcentaje_ejecucion: float, obligacion: float, pagos: float, porcentaje_pagos: float, saldo_por_apropiar: float, saldo_por_comprometer: float, saldo_por_obligar: float, saldo_por_pagar: float}
     */
    public function pantalla(): array
    {
        $resumen = $this->resumen();

        return [
            'inicial' => $resumen['inicial'],
            'adicion' => $resumen['adicion'],
            'reduccion' => $resumen['reduccion'],
            'credito' => $resumen['credito'],
            'contracredito' => $resumen['contracredito'],
            'definitivo' => $resumen['definitivo'],
            'disponibilidad' => $resumen['disponibilidad_definitivo'],
            'compromisos' => $resumen['compromisos_definitivo'],
            'porcentaje_ejecucion' => $resumen['porcentaje_ejecucion'],
            'obligacion' => $resumen['obligacion'],
            'pagos' => $resumen['pagos'],
            'porcentaje_pagos' => $resumen['porcentaje_pagos'],
            'saldo_por_apropiar' => $resumen['saldo_por_apropiar'],
            'saldo_por_comprometer' => $resumen['saldo_por_comprometer'],
            'saldo_por_obligar' => $resumen['saldo_por_obligar'],
            'saldo_por_pagar' => $resumen['saldo_por_pagar'],
        ];
    }

    /**
     * Todas las columnas con los nombres de la legacy: las del periodo (sin
     * sufijo), las del anterior (`_anterior`), los totales (`_total`), el
     * definitivo, las disponibilidades y los compromisos netos
     * (`_definitivo`), los cuatro saldos y los porcentajes. Los porcentajes
     * son números enteros, como el `round(x, 2) * 100` de la legacy, sin el
     * signo `%` que ella les pegaba.
     *
     * @return array<string, float>
     */
    public function resumen(): array
    {
        $totales = $this->totales();
        $resumen = ['inicial' => $this->inicial];
        foreach (self::COLUMNAS as $columna) {
            $resumen[$columna] = $this->periodo[$columna];
            $resumen[$columna.'_anterior'] = $this->anterior[$columna];
            $resumen[$columna.'_total'] = $totales[$columna];
        }

        foreach (['' => $this->periodo, '_total' => $totales] as $sufijo => $valores) {
            $definitivo = self::definitivoDe($this->inicial, $valores);
            $disponibilidad = round($valores['disponibilidad'] - $valores['disponibilidad_liberados'], 2);
            $compromisos = round($valores['compromisos'] - $valores['compromisos_liberados'], 2);
            $resumen['definitivo'.$sufijo] = $definitivo;
            $resumen['disponibilidad_definitivo'.$sufijo] = $disponibilidad;
            $resumen['compromisos_definitivo'.$sufijo] = $compromisos;
            $resumen['saldo_por_apropiar'.$sufijo] = round($definitivo - $disponibilidad, 2);
            $resumen['saldo_por_comprometer'.$sufijo] = round($definitivo - $compromisos, 2);
            $resumen['saldo_por_obligar'.$sufijo] = round($compromisos - $valores['obligacion'], 2);
            $resumen['saldo_por_pagar'.$sufijo] = round($valores['obligacion'] - $valores['pagos'], 2);
            $resumen['porcentaje_apropiado'.$sufijo] = self::porcentaje($disponibilidad, $definitivo);
            $resumen['porcentaje_ejecucion'.$sufijo] = self::porcentaje($compromisos, $definitivo);
            $resumen['porcentaje_pagos'.$sufijo] = self::porcentaje($valores['pagos'], $definitivo);
        }

        return $resumen;
    }

    /**
     * @return array<string, float>
     */
    private function totales(): array
    {
        $totales = [];
        foreach (self::COLUMNAS as $columna) {
            $totales[$columna] = round($this->periodo[$columna] + $this->anterior[$columna], 2);
        }

        return $totales;
    }

    /**
     * @param  array<string, float>  $valores
     */
    private static function definitivoDe(float $inicial, array $valores): float
    {
        return round($inicial + $valores['adicion'] - $valores['reduccion'] + $valores['credito'] - $valores['contracredito'], 2);
    }

    /**
     * `round(valor / definitivo, 2) * 100`, o 0 sin definitivo positivo,
     * como la legacy; redondeado otra vez para no arrastrar decimales de
     * coma flotante (la legacy mostraba a veces `28.999999999999996%`).
     */
    private static function porcentaje(float $valor, float $definitivo): float
    {
        return $definitivo > 0 ? round(round($valor / $definitivo, 2) * 100, 2) : 0.0;
    }
}
