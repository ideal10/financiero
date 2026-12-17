<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

/**
 * What the Conciliación bancaria screen shows for a bank account and period:
 * the saved bank statement balance, the book balances, the totals of the
 * vouchers reconciled and not, the calculated statement balance, the
 * difference and the vouchers.
 */
final readonly class ReconciliationWorksheet
{
    /**
     * @param  list<ReconciliationEntry>  $entries
     */
    public function __construct(
        public float $statementBalance,
        public float $difference,
        public float $openingBalance,
        public float $closingBalance,
        public float $reconciledDebit,
        public float $reconciledCredit,
        public float $pendingDebit,
        public float $pendingCredit,
        public float $totalDebit,
        public float $totalCredit,
        public float $calculatedStatementBalance,
        public array $entries,
    ) {
    }

    /**
     * @return array{statement_balance: float, difference: float, opening_balance: float, closing_balance: float, reconciled_debit: float, reconciled_credit: float, pending_debit: float, pending_credit: float, total_debit: float, total_credit: float, calculated_statement_balance: float, entries: list<array<string, string|float|bool>>}
     */
    public function toArray(): array
    {
        return [
            'statement_balance' => $this->statementBalance,
            'difference' => $this->difference,
            'opening_balance' => $this->openingBalance,
            'closing_balance' => $this->closingBalance,
            'reconciled_debit' => $this->reconciledDebit,
            'reconciled_credit' => $this->reconciledCredit,
            'pending_debit' => $this->pendingDebit,
            'pending_credit' => $this->pendingCredit,
            'total_debit' => $this->totalDebit,
            'total_credit' => $this->totalCredit,
            'calculated_statement_balance' => $this->calculatedStatementBalance,
            'entries' => array_map(fn (ReconciliationEntry $entry): array => $entry->toArray(), $this->entries),
        ];
    }
}
