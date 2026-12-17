<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use App\Pdf\Signatory;

/**
 * The budget registration certificate (registro presupuestal de compromiso,
 * RP): its key data, the general information of its CDP request, the
 * beneficiary and any contract assignee, the budget imputation, the
 * operating and investment breakdowns, the budget items it commits and who
 * certifies it.
 */
final readonly class CertificadoRp
{
    public const int OPERATING = 1;

    public const int INVESTMENT = 2;

    /**
     * @param  int  $budgetType  self::OPERATING, self::INVESTMENT or any other for both
     * @param  array{document: string, name: string}|null  $assignee  who the contract was assigned to (cesión), if anyone
     * @param  list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>  $operatingLines
     * @param  list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>  $investmentLines
     * @param  list<array{code: string, description: string, value: float}>  $items
     * @param  list<array{code: string, name: string}>  $sectoralDetails
     * @param  list<array{code: string, name: string}>  $sectoralExpenses
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $cdpNumber,
        public string $fiscalYear,
        public float $amount,
        public Signatory $certifier,
        public string $validityType = '',
        public string $procurementPlan = '',
        public string $procurementMethod = '',
        public int $budgetType = 0,
        public string $expenseType = '',
        public string $sectorCode = '',
        public string $sectorName = '',
        public bool $isContract = false,
        public string $contractType = '',
        public string $actNumber = '',
        public string $actDate = '',
        public string $contractNumber = '',
        public string $beneficiaryDocument = '',
        public string $beneficiaryName = '',
        public string $purpose = '',
        public ?array $assignee = null,
        public string $section = '',
        public string $sectionComponent = '',
        public string $dependency = '',
        public array $operatingLines = [],
        public array $investmentLines = [],
        public array $items = [],
        public array $sectoralDetails = [],
        public array $sectoralExpenses = [],
        public string $madeBy = '',
    ) {
    }

    /**
     * The position in "EL … CERTIFICA": the certifier's, or the budget
     * head's when none is set up.
     */
    public function certifyingPosition(): string
    {
        return $this->certifier->position !== '' ? $this->certifier->position : 'JEFE DE PRESUPUESTO';
    }

    public function itemsTotal(): float
    {
        return array_sum(array_column($this->items, 'value'));
    }
}
