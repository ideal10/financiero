<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * A line of a CDP request (`plan_solicitud_cdp_det`) as the CDP made from
 * it stores it. The expense type is the one whose account prefix the
 * account starts with, not the request's `tipo_presupuesto`, whose codes
 * (1 operating, 2 investment, 4 debt) the legacy screen read as the
 * expense type ids (2 debt, 3 investment).
 */
final readonly class LineaSolicitudCdp
{
    /**
     * @param  string  $expenseType  `ccpettipo_gasto.id`, '' when no prefix matches
     * @param  string  $project  the project's code (the request stores its id)
     * @param  array<string, string>  $names  what the screen shows next to each code
     */
    public function __construct(
        public string $expenseType,
        public string $expenseTypeName,
        public string $budgetSection,
        public string $paymentMethod,
        public string $expenseValidity,
        public string $account,
        public string $source,
        public string $cpc,
        public string $program,
        public string $project,
        public string $sectoralDetail,
        public string $goal,
        public float $value,
        public array $names = [],
    ) {
    }

    public function isInvestment(): bool
    {
        return $this->expenseType === SaldoRubroFilters::INVESTMENT;
    }

    public function balanceFilters(string $fiscalYear): SaldoRubroFilters
    {
        return new SaldoRubroFilters(
            account: $this->account,
            source: $this->source,
            fiscalYear: $fiscalYear,
            expenseType: $this->expenseType,
            budgetSection: $this->budgetSection,
            paymentMethod: $this->paymentMethod,
            expenseValidity: $this->expenseValidity,
            project: $this->project,
            program: $this->program,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
