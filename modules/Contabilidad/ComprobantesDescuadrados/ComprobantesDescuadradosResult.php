<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesDescuadrados;

/**
 * The Comprobantes Descuadrados report: its rows in the legacy order and the
 * totals of the unbalanced and blank-account rows.
 */
final readonly class ComprobantesDescuadradosResult
{
    /**
     * @param  list<ComprobantesDescuadradosEntry>  $entries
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
            'entries' => array_map(fn (ComprobantesDescuadradosEntry $entry): array => $entry->toArray(), $this->entries),
            'total_debits' => $this->totalDebits,
            'total_credits' => $this->totalCredits,
        ];
    }
}
