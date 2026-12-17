<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

/**
 * The Libro diario: its lines in the chosen order and the month's totals.
 */
final readonly class GeneralJournalResult
{
    /**
     * @param  list<GeneralJournalEntry>  $entries
     */
    public function __construct(
        public array $entries,
        public float $totalDebits,
        public float $totalCredits,
    ) {
    }

    /**
     * @return array{entries: list<array<string, bool|float|string>>, total_debits: float, total_credits: float}
     */
    public function toArray(): array
    {
        return [
            'entries' => array_map(fn (GeneralJournalEntry $entry): array => $entry->toArray(), $this->entries),
            'total_debits' => $this->totalDebits,
            'total_credits' => $this->totalCredits,
        ];
    }
}
