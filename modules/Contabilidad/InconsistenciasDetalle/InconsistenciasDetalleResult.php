<?php

declare(strict_types=1);

namespace Modules\Contabilidad\InconsistenciasDetalle;

/**
 * The vouchers of the Comprobantes sin cuenta contable or anulados report and
 * the totals of the lines listed, added up in the order of the rows (the
 * vouchers without account showed no totals).
 */
final readonly class InconsistenciasDetalleResult
{
    /**
     * @param  list<InconsistenciasDetalleEntry>  $entries
     */
    public function __construct(
        public array $entries,
        public float $debit,
        public float $credit,
    ) {
    }

    /**
     * @return array{entries: list<array<string, string|float>>, debit: float, credit: float, debit_formato: string, credit_formato: string}
     */
    public function toArray(): array
    {
        return [
            'entries' => array_map(fn (InconsistenciasDetalleEntry $entry): array => $entry->toArray(), $this->entries),
            'debit' => $this->debit,
            'credit' => $this->credit,
            'debit_formato' => number_format($this->debit, 2),
            'credit_formato' => number_format($this->credit, 2),
        ];
    }
}
