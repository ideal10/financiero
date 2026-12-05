<?php

declare(strict_types=1);

namespace App\Treasury\PaymentOrder;

use App\Budget\Signatory;

/**
 * A payment order (obligación, `tesoordenpago`): what the entity owes a
 * beneficiary under a budget registration, with the procurement data of its
 * CDP request, the withholdings applied, the budget breakdown and items it
 * charges, its accounting entries and who signs it.
 */
final readonly class PaymentOrder
{
    public const int OPERATING = 1;

    public const int INVESTMENT = 2;

    /**
     * @param  int  $budgetType  self::OPERATING, self::INVESTMENT or any other for both
     * @param  list<array{name: string, base: float, percentage: string, value: float}>  $withholdings
     * @param  list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>  $operatingLines
     * @param  list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>  $investmentLines
     * @param  list<array{code: string, description: string, value: float}>  $items
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     * @param  list<Signatory>  $signatories
     * @param  string  $status  S active, N voided, R reversed
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $fiscalYear,
        public string $budgetRegistration,
        public float $amount,
        public float $amountToPay,
        public float $withholdingsAmount = 0.0,
        public float $withholdingBase = 0.0,
        public float $vat = 0.0,
        public string $procurementPlan = '',
        public string $procurementMethod = '',
        public int $budgetType = 0,
        public string $expenseType = '',
        public string $sectorCode = '',
        public string $sectorName = '',
        public bool $isContract = false,
        public string $contractNumber = '',
        public string $contractType = '',
        public string $actNumber = '',
        public string $actDate = '',
        public string $beneficiaryName = '',
        public string $beneficiaryDocument = '',
        public string $detail = '',
        public array $withholdings = [],
        public array $operatingLines = [],
        public array $investmentLines = [],
        public array $items = [],
        public array $accountingEntries = [],
        public array $signatories = [],
        public string $madeBy = '',
        public string $status = 'S',
    ) {
    }

    /**
     * An account's debits and credits as the payment order shows them: the
     * credits alone when they exceed the debits, the debits alone
     * otherwise.
     *
     * @return array{debit: float, credit: float}
     */
    public static function entrySide(float $debit, float $credit): array
    {
        return round($debit, 2) - round($credit, 2) < 0
            ? ['debit' => 0.0, 'credit' => $credit]
            : ['debit' => $debit, 'credit' => 0.0];
    }

    public function debitTotal(): float
    {
        return array_sum(array_column($this->accountingEntries, 'debit'));
    }

    public function creditTotal(): float
    {
        return array_sum(array_column($this->accountingEntries, 'credit'));
    }

    public function isVoided(): bool
    {
        return $this->status === 'N';
    }

    public function isReversed(): bool
    {
        return $this->status === 'R';
    }
}
