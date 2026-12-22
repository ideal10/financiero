<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReporteFuentes;

use Modules\Presupuesto\ReportePac\FiltrosReportePac;

/**
 * El reporte por fuente de recursos: las filas, sus totales y lo que no
 * cuadra entre los ingresos y los gastos de cada una.
 */
final readonly class ReporteFuentes
{
    public const string TITULO = 'Reporte por fuente de recursos';

    /** Las columnas de FilaFuente::valores() con su título completo. */
    public const array COLUMNAS = [
        'inicial_ingresos' => 'Inicial ingresos',
        'inicial_gastos' => 'Inicial gastos',
        'adicion_ingresos' => 'Adición ingresos',
        'adicion_gastos' => 'Adición gastos',
        'reduccion_ingresos' => 'Reducción ingresos',
        'reduccion_gastos' => 'Reducción gastos',
        'credito' => 'Traslado crédito',
        'contracredito' => 'Traslado contracrédito',
        'definitivo_ingresos' => 'Definitivo ingresos',
        'definitivo_gastos' => 'Definitivo gastos',
        'recaudo' => 'Recaudo',
        'pago' => 'Pago',
        'diferencia' => 'Diferencia (recaudo - pago)',
    ];

    /** Las parejas de columnas que deben ser iguales en una fuente. */
    private const array PAREJAS = [
        ['inicial_ingresos', 'inicial_gastos'],
        ['adicion_ingresos', 'adicion_gastos'],
        ['reduccion_ingresos', 'reduccion_gastos'],
        ['credito', 'contracredito'],
        ['definitivo_ingresos', 'definitivo_gastos'],
    ];

    /**
     * @param  list<FilaFuente>  $filas
     * @param  array<int|string, string>  $nombresVigencias  el nombre de cada vigencia del gasto
     * @param  list<string>  $sinLeer  las bases de la red que no se pudieron abrir
     */
    public function __construct(
        public FiltrosReportePac $filtros,
        public array $filas,
        public array $nombresVigencias = [],
        public array $sinLeer = [],
    ) {
    }

    /**
     * @return array<string, float>  por columna
     */
    public function totales(): array
    {
        $totales = array_fill_keys(array_keys(self::COLUMNAS), 0.0);
        foreach ($this->filas as $fila) {
            foreach ($fila->valores() as $columna => $valor) {
                $totales[$columna] = round($totales[$columna] + $valor, 2) + 0.0;
            }
        }

        return $totales;
    }

    /**
     * Las columnas que se marcan en rojo, como en la legacy: las parejas de
     * ingresos y gastos (o de traslados) distintas, y la diferencia negativa.
     *
     * @param  array<string, float>  $valores
     * @return list<string>
     */
    public static function descuadres(array $valores): array
    {
        $columnas = [];
        foreach (self::PAREJAS as [$una, $otra]) {
            if ($valores[$una] !== $valores[$otra]) {
                array_push($columnas, $una, $otra);
            }
        }
        if ($valores['diferencia'] < 0) {
            $columnas[] = 'diferencia';
        }

        return $columnas;
    }

    /**
     * Las vigencias del gasto y las fuentes elegidas, para los encabezados.
     *
     * @return array{vigencia: string, fuentes: string}
     */
    public function descripcion(): array
    {
        $fuentes = count($this->filtros->fuentes);

        return [
            'vigencia' => $this->filtros->vigenciasGasto === [] ? 'Todas' : implode(', ', array_map(
                fn (string $codigo): string => trim($codigo.' '.($this->nombresVigencias[$codigo] ?? '')),
                $this->filtros->vigenciasGasto,
            )),
            'fuentes' => match (true) {
                $fuentes === 0 => 'Todas',
                $fuentes === 1 => $this->filtros->fuentes[0],
                default => $fuentes.' elegidas',
            },
        ];
    }

    public function nombreArchivo(string $extension): string
    {
        return 'reporte-fuentes-'.$this->filtros->fechaInicial.'-'.$this->filtros->fechaFinal.'.'.$extension;
    }
}
