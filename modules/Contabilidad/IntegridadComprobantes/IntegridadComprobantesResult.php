<?php

declare(strict_types=1);

namespace Modules\Contabilidad\IntegridadComprobantes;

/**
 * The rows of an Estado comprobantes integrity check and the totals of their
 * debits and credits, added up in the order of the rows (only the
 * non-auxiliary accounts check has amounts).
 */
final readonly class IntegridadComprobantesResult
{
    /**
     * @param  list<IntegridadComprobantesEntry>  $entries
     */
    public function __construct(
        public array $entries,
        public float $debit = 0.0,
        public float $credit = 0.0,
    ) {
    }

    /**
     * @return array{entries: list<array<string, string|float>>, debit: float, credit: float, debit_formato: string, credit_formato: string}
     */
    public function toArray(): array
    {
        return [
            'entries' => array_map(fn (IntegridadComprobantesEntry $entry): array => $entry->toArray(), $this->entries),
            'debit' => $this->debit,
            'credit' => $this->credit,
            'debit_formato' => number_format($this->debit, 2),
            'credit_formato' => number_format($this->credit, 2),
        ];
    }
}
