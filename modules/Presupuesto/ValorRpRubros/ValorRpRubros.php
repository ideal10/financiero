<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ValorRpRubros;

/**
 * El reporte: las filas de unas fechas y su total.
 */
final readonly class ValorRpRubros
{
    public const string TITULO = 'Valor de RP por rubros presupuestales';

    /**
     * @param  list<FilaValorRp>  $filas
     */
    public function __construct(public FiltrosValorRpRubros $filtros, public array $filas)
    {
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (FilaValorRp $fila): float => $fila->valor, $this->filas)), 2);
    }

    /** Cuántos RP distintos hay: uno con varios rubros cuenta una vez. */
    public function cantidadRp(): int
    {
        return count(array_unique(array_map(static fn (FilaValorRp $fila): string => $fila->vigencia.'|'.$fila->rp, $this->filas)));
    }

    public function nombreArchivo(): string
    {
        $fechas = array_filter($this->filtros->toQuery());

        return implode('_', ['valor-rp-rubros', ...array_values($fechas)]).'.xlsx';
    }
}
