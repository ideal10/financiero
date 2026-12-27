<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Pdf\Signatory;

/**
 * A disbursement (egreso): the payment of a payment order to its
 * beneficiary, with the order's procurement data, the withholdings applied,
 * the budget items paid, its accounting entries, the third parties and bank
 * accounts it was split into and who signs it.
 */
final readonly class Egreso
{
    public const int OPERATING = 1;

    public const int INVESTMENT = 2;

    /**
     * @param  int  $budgetType  self::OPERATING, self::INVESTMENT or any other for both
     * @param  list<array{name: string, code: string, percentage: string, value: float}>  $withholdings
     * @param  list<array{code: string, description: string, value: float}>  $items
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     * @param  list<array{document: string, name: string, account: string, accountName: string, value: float}>  $thirdPartyAccounts
     * @param  list<Signatory>  $signatories
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $fiscalYear,
        public string $paymentOrder,
        public float $orderAmount,
        public float $withholdingsAmount,
        public float $amountToPay,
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
        public string $entityBankAccount = '',
        public string $paymentMethod = '',
        public string $beneficiaryName = '',
        public string $beneficiaryDocument = '',
        public string $beneficiaryBankAccount = '',
        public string $detail = '',
        public array $withholdings = [],
        public array $items = [],
        public array $accountingEntries = [],
        public array $thirdPartyAccounts = [],
        public array $signatories = [],
        public string $madeBy = '',
        public bool $isActive = true,
        /** Dice que solo paga una parte de la obligación; vacío si la paga toda. */
        public string $partialNote = '',
    ) {
    }

    /**
     * An account's debits and credits netted into a single side, as the
     * disbursement shows them: the balance on the debit side when it is
     * positive, on the credit side when it is negative.
     *
     * @return array{debit: float, credit: float}
     */
    public static function netEntry(float $debit, float $credit): array
    {
        $balance = round($debit, 2) - round($credit, 2);

        return $balance < 0
            ? ['debit' => 0.0, 'credit' => -$balance]
            : ['debit' => $balance, 'credit' => 0.0];
    }

    public function debitTotal(): float
    {
        return array_sum(array_column($this->accountingEntries, 'debit'));
    }

    public function creditTotal(): float
    {
        return array_sum(array_column($this->accountingEntries, 'credit'));
    }
}
