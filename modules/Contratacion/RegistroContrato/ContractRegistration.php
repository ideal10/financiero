<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use App\Budget\Signatory;

/**
 * A contract registration (registro de contrato) as printed: its key data,
 * the general information of the contract or administrative act, the
 * contractor, the scope items, the budget breakdown and items of its CDP and
 * who certifies it.
 */
final readonly class ContractRegistration
{
    public const int OPERATING = 1;

    public const int INVESTMENT = 2;

    public const int BOTH = 3;

    /**
     * @param  int  $budgetType  self::OPERATING, self::INVESTMENT or self::BOTH
     * @param  list<array{description: string, unit: string, quantity: float, unitValue: float, total: float}>  $scope
     * @param  list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>  $operatingLines
     * @param  list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>  $investmentLines
     * @param  list<array{code: string, description: string, value: float}>  $items
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $cdpNumber,
        public string $fiscalYear,
        public float $amount,
        public Signatory $certifier,
        public string $procurementPlan = '',
        public string $procurementMethod = '',
        public int $budgetType = 0,
        public bool $isContract = false,
        public bool $isAdministrativeAct = false,
        public string $contractType = '',
        public string $contractNumber = '',
        public string $actNumber = '',
        public string $actDate = '',
        public string $durationMonths = '',
        public string $durationDays = '',
        public bool $hasGuarantees = false,
        public string $contractorDocument = '',
        public string $contractorName = '',
        public string $bankAccount = '',
        public string $purpose = '',
        public string $paymentTerms = '',
        public array $scope = [],
        public array $operatingLines = [],
        public array $investmentLines = [],
        public array $items = [],
        public string $madeBy = '',
    ) {
    }

    public function scopeTotal(): float
    {
        return array_sum(array_column($this->scope, 'total'));
    }

    public function itemsTotal(): float
    {
        return array_sum(array_column($this->items, 'value'));
    }
}
