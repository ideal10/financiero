<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

/**
 * A computed trial balance: its lines in account order, the number of
 * digits of the accounts at the report's level, and the column totals,
 * which add up only the lines at that level (the parents repeat them).
 */
final readonly class BalancePruebaResult
{
    /**
     * @param  list<BalancePruebaLine>  $lines
     */
    public function __construct(
        public array $lines,
        public int $digits,
        public float $totalOpeningBalance,
        public float $totalDebits,
        public float $totalCredits,
        public float $totalClosingBalance,
    ) {
    }

    /**
     * The totals as the legacy screen posted them to its PDF and Excel: to
     * 14 significant digits, which can differ by a cent from the totals it
     * showed on screen.
     *
     * @return array{opening_balance: float, debits: float, credits: float, closing_balance: float}
     */
    public function exportedTotals(): array
    {
        return array_map(
            fn (float $total): float => Valor::computed($total)->stored(),
            ['opening_balance' => $this->totalOpeningBalance, 'debits' => $this->totalDebits, 'credits' => $this->totalCredits, 'closing_balance' => $this->totalClosingBalance],
        );
    }

    /**
     * Whether the line is at the report's level (and not a parent).
     */
    public function isDetail(BalancePruebaLine $line): bool
    {
        return strlen($line->accountCode) === $this->digits;
    }

    /**
     * @return array{lines: list<array{code: string, name: string, opening_balance: float, debits: float, credits: float, closing_balance: float, detail: bool, auxiliary: bool}>, totals: array{opening_balance: float, debits: float, credits: float, closing_balance: float}}
     */
    public function toArray(): array
    {
        return [
            'lines' => array_map(fn (BalancePruebaLine $line): array => [
                'code' => $line->accountCode,
                'name' => $line->accountName,
                'opening_balance' => $line->openingBalance,
                'debits' => $line->debits,
                'credits' => $line->credits,
                'closing_balance' => $line->closingBalance,
                'detail' => $this->isDetail($line),
                'auxiliary' => $line->isAuxiliary,
            ], $this->lines),
            'totals' => [
                'opening_balance' => $this->totalOpeningBalance,
                'debits' => $this->totalDebits,
                'credits' => $this->totalCredits,
                'closing_balance' => $this->totalClosingBalance,
            ],
        ];
    }
}
