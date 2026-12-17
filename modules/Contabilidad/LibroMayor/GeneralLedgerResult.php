<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

/**
 * The Libro mayor y balances: the accounts in code order and the totals of
 * the accounts at the report's level.
 */
final readonly class GeneralLedgerResult
{
    /** The amounts each line and the totals carry, in column order. */
    public const array AMOUNTS = ['opening_debits', 'opening_credits', 'debits', 'credits', 'closing_debit', 'closing_credit'];

    /**
     * @param  list<GeneralLedgerLine>  $lines
     * @param  array{opening_debits: float, opening_credits: float, debits: float, credits: float, closing_debit: float, closing_credit: float}  $totals
     */
    public function __construct(
        public array $lines,
        public array $totals,
    ) {
    }

    /**
     * @param  list<GeneralLedgerLine>  $lines
     */
    public static function fromLines(array $lines): self
    {
        $totals = array_fill_keys(self::AMOUNTS, 0.0);
        foreach ($lines as $line) {
            if (! $line->isReportLevel) {
                continue;
            }
            $totals['opening_debits'] += $line->openingDebits;
            $totals['opening_credits'] += $line->openingCredits;
            $totals['debits'] += $line->debits;
            $totals['credits'] += $line->credits;
            $totals['closing_debit'] += $line->closingDebit;
            $totals['closing_credit'] += $line->closingCredit;
        }

        return new self($lines, $totals);
    }

    /**
     * @return array{lines: list<array<string, mixed>>, totals: array<string, float>}
     */
    public function toArray(): array
    {
        return [
            'lines' => array_map(fn (GeneralLedgerLine $line): array => $line->toArray(), $this->lines),
            'totals' => $this->totals,
        ];
    }
}
