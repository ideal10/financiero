<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

/**
 * One account of the Libro mayor y balances. $isReportLevel marks the
 * accounts at the chosen level: the screen shows them in normal weight,
 * opens their ledger on a double click and adds them into the totals; the
 * accounts above them are their parents, in bold.
 */
final readonly class GeneralLedgerLine
{
    public function __construct(
        public string $accountCode,
        public string $accountName,
        public float $openingDebits,
        public float $openingCredits,
        public float $debits,
        public float $credits,
        public float $closingDebit,
        public float $closingCredit,
        public bool $isReportLevel,
    ) {
    }

    /**
     * @return array{code: string, name: string, opening_debits: float, opening_credits: float, debits: float, credits: float, closing_debit: float, closing_credit: float, report_level: bool}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->accountCode,
            'name' => $this->accountName,
            'opening_debits' => $this->openingDebits,
            'opening_credits' => $this->openingCredits,
            'debits' => $this->debits,
            'credits' => $this->credits,
            'closing_debit' => $this->closingDebit,
            'closing_credit' => $this->closingCredit,
            'report_level' => $this->isReportLevel,
        ];
    }
}
