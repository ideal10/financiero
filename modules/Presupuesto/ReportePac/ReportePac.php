<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReportePac;

use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;

/**
 * El reporte PAC: lo recaudado, lo pagado y su diferencia por fuente y mes.
 * Como en la legacy, solo tiene los meses en que alguna fuente se movió.
 */
final readonly class ReportePac
{
    public const string TITULO = 'Reporte PAC';

    /** Las tres tablas del reporte, en su orden. */
    public const array SECCIONES = [
        'recaudos' => 'Recaudos',
        'pagos' => 'Pagos',
        'diferencias' => 'Diferencias (recaudo - pago)',
    ];

    /** @var list<string> los meses `aaaa-mm` con movimiento, en orden */
    public array $meses;

    /**
     * @param  list<FilaPac>  $filas
     * @param  array<int|string, string>  $nombresVigencias  el nombre de cada vigencia del gasto
     */
    public function __construct(public FiltrosReportePac $filtros, public array $filas, public array $nombresVigencias = [])
    {
        $meses = [];
        foreach ($filas as $fila) {
            $meses += $fila->recaudos + $fila->pagos;
        }
        ksort($meses);
        $this->meses = array_map(strval(...), array_keys($meses));
    }

    /**
     * El nombre del mes, con el año si el rango es de varios.
     */
    public function nombreMes(string $mes): string
    {
        return MesesEjecucion::nombre((int) substr($mes, 5, 2)).($this->filtros->variosAnios() ? ' '.substr($mes, 0, 4) : '');
    }

    /**
     * Los valores de una fuente en una sección: uno por mes y al final su
     * suma.
     *
     * @return list<float>
     */
    public function valores(FilaPac $fila, string $seccion): array
    {
        $valores = array_map(fn (string $mes): float => $fila->valor($seccion, $mes), $this->meses);

        return [...$valores, round(array_sum($valores), 2) + 0.0];
    }

    /**
     * Los totales de una sección: uno por mes y al final el del rango.
     *
     * @return list<float>
     */
    public function totales(string $seccion): array
    {
        $totales = array_fill(0, count($this->meses) + 1, 0.0);
        foreach ($this->filas as $fila) {
            foreach ($this->valores($fila, $seccion) as $indice => $valor) {
                $totales[$indice] += $valor;
            }
        }

        return array_map(fn (float $total): float => round($total, 2) + 0.0, $totales);
    }

    /**
     * El total del rango de cada sección, para el resumen.
     *
     * @return array{recaudos: float, pagos: float, diferencias: float}
     */
    public function resumen(): array
    {
        return array_map(function (string $seccion): float {
            $totales = $this->totales($seccion);

            return end($totales);
        }, array_combine(array_keys(self::SECCIONES), array_keys(self::SECCIONES)));
    }

    /**
     * Lo recaudado y pagado cada mes, para las gráficas y la proyección.
     *
     * @return list<array{mes: string, nombre: string, recaudo: float, pago: float}>
     */
    public function porMes(): array
    {
        $recaudos = $this->totales('recaudos');
        $pagos = $this->totales('pagos');

        return array_map(fn (string $mes, int $indice): array => [
            'mes' => $mes,
            'nombre' => $this->nombreMes($mes),
            'recaudo' => $recaudos[$indice],
            'pago' => $pagos[$indice],
        ], $this->meses, array_keys($this->meses));
    }

    /**
     * Los filtros elegidos, para el encabezado de los archivos.
     *
     * @return array{vigencia: string, fuentes: string}
     */
    public function descripcion(): array
    {
        $elegidas = count($this->filtros->fuentes);

        return [
            'vigencia' => $this->filtros->vigenciasGasto === [] ? 'Todas' : implode(', ', array_map(
                fn (string $codigo): string => trim($codigo.' '.($this->nombresVigencias[$codigo] ?? '')),
                $this->filtros->vigenciasGasto,
            )),
            'fuentes' => match ($elegidas) {
                0 => 'Todas',
                1 => $this->filtros->fuentes[0],
                default => $elegidas.' elegidas',
            },
        ];
    }

    public function nombreArchivo(string $extension): string
    {
        return 'reporte_pac_'.$this->filtros->fechaInicial.'_'.$this->filtros->fechaFinal.'.'.$extension;
    }
}
