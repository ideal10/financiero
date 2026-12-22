<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SaldosRp;

/**
 * El reporte de saldos leído: los filtros, las filas y sus totales.
 */
final readonly class SaldosRp
{
    public const string TITULO = 'Saldos de registros presupuestales';

    /**
     * @param  list<FilaSaldoRp>  $filas
     */
    public function __construct(public FiltrosSaldosRp $filtros, public array $filas)
    {
    }

    /**
     * @return array{valor: float, obligado: float, saldo: float}
     */
    public function totales(): array
    {
        $suma = fn (callable $valor): float => round(array_sum(array_map($valor, $this->filas)), 2) + 0.0;

        return [
            'valor' => $suma(static fn (FilaSaldoRp $fila): float => $fila->valor),
            'obligado' => $suma(static fn (FilaSaldoRp $fila): float => $fila->obligado),
            'saldo' => $suma(static fn (FilaSaldoRp $fila): float => $fila->saldo()),
        ];
    }

    /** Cuántos RP distintos hay: uno con varios rubros cuenta una vez. */
    public function cantidadRp(): int
    {
        return count(array_unique(array_map(static fn (FilaSaldoRp $fila): string => $fila->vigencia.'|'.$fila->rp, $this->filas)));
    }

    public function nombreArchivo(): string
    {
        $partes = array_filter([$this->filtros->fechaInicial, $this->filtros->fechaFinal, (string) preg_replace('/[^\w-]+/', '-', $this->filtros->contrato)]);

        return implode('_', ['saldos-rp', ...$partes]).'.xlsx';
    }
}
