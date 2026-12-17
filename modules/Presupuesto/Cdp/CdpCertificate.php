<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Pdf\Signatory;

/**
 * The budget availability certificate (certificado de disponibilidad
 * presupuestal, CDP): its general information, the budget imputation, the
 * operating and investment breakdowns, the future-year commitments, the
 * budget items it reserves and who certifies it.
 */
final readonly class CdpCertificate
{
    public const int OPERATING = 1;

    public const int INVESTMENT = 2;

    /**
     * @param  int  $budgetType  self::OPERATING, self::INVESTMENT or any other for both
     * @param  list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>  $operatingLines
     * @param  list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>  $investmentLines
     * @param  array{agreementNumber: string, purpose: string, total: float, rows: list<array{year: string, sector: string, source: string, project: string, value: float}>}|null  $futureYears
     * @param  list<array{code: string, description: string, value: float}>  $items
     * @param  list<array{code: string, name: string}>  $sectoralDetails
     * @param  list<array{code: string, name: string}>  $sectoralExpenses
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $expiryDate,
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
        public string $purpose = '',
        public string $section = '',
        public string $sectionComponent = '',
        public string $dependency = '',
        public array $operatingLines = [],
        public array $investmentLines = [],
        public ?array $futureYears = null,
        public array $items = [],
        public array $sectoralDetails = [],
        public array $sectoralExpenses = [],
        public string $madeBy = '',
        public bool $isReversal = false,
        public bool $isVoided = false,
    ) {
    }

    /**
     * The position in "EL SUSCRITO … CERTIFICA": the certifier's, or the
     * budget head's when none is set up.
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
