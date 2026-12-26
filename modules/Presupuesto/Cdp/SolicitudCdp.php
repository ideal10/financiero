<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Pdf\Signatory;

/**
 * A request for a budget availability certificate (solicitud de CDP) as
 * printed: who requests it and its key data, the general information, the
 * budget imputation, the operating and investment breakdowns, the budget
 * items, the sectoral codes, the future-year commitments and the spending
 * authorizer (ordenador del gasto).
 */
final readonly class SolicitudCdp
{
    /**
     * @param  int  $budgetType  CdpRequestPrintRequest::OPERATING, ::INVESTMENT or any other for both
     * @param  list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>  $operatingLines
     * @param  list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>  $investmentLines
     * @param  list<array{code: string, description: string, value: float}>  $items
     * @param  list<array{code: string, name: string}>  $sectoralDetails
     * @param  list<array{code: string, name: string}>  $sectoralExpenses
     * @param  string  $certificates  los números de los certificados de proyecto de los que sale, "12, 15"
     * @param  string  $procurementCertificate  el certificado del plan de adquisiciones, "328 del 09/12/2026"
     * @param  array{agreementNumber: string, purpose: string, total: float, rows: list<array{year: string, sector: string, source: string, project: string, value: float}>}|null  $futureYears
     */
    public function __construct(
        public string $number,
        public string $requestDate,
        public string $expiryDate,
        public string $fiscalYear,
        public string $requester,
        public Signatory $authorizer,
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
        public array $items = [],
        public array $sectoralDetails = [],
        public array $sectoralExpenses = [],
        public ?array $futureYears = null,
        public string $madeBy = '',
        public string $certificates = '',
        public string $procurementCertificate = '',
    ) {
    }

    public function itemsTotal(): float
    {
        return array_sum(array_column($this->items, 'value'));
    }

    /**
     * What the request asks for: its items plus its future-year
     * commitments.
     */
    public function amount(): float
    {
        return $this->itemsTotal() + ($this->futureYears['total'] ?? 0.0);
    }
}
