<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesDescuadradosCentroCosto;

/**
 * The Comprobantes Descuadrados por Centro de Costo report: its rows in the
 * legacy order and the totals the legacy screen added.
 */
final readonly class ComprobantesDescuadradosCentroCostoResult
{
    /**
     * @param  list<ComprobantesDescuadradosCentroCostoEntry>  $entries
     */
    public function __construct(
        public array $entries,
        public float $totalDebits,
        public float $totalCredits,
    ) {
    }

    /**
     * @return array{entries: list<array<string, mixed>>, total_debits: float, total_credits: float}
     */
    public function toArray(): array
    {
        return [
            'entries' => array_map(fn (ComprobantesDescuadradosCentroCostoEntry $entry): array => $entry->toArray(), $this->entries),
            'total_debits' => $this->totalDebits,
            'total_credits' => $this->totalCredits,
        ];
    }
}
