<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * The budget line whose available balance the CDP básico screen shows:
 * the account (operating and debt service) or the project and its
 * programmatic indicator (investment), with the source, the budget
 * section, the payment method and the expense validity.
 *
 * Kept quirk: the legacy screen never sent the account for an investment
 * line, nor the project and indicator for an operating one, and its
 * balance function then compared those columns with ''. The filters blank
 * them the same way, so additions, reductions and transfers of an
 * investment line only count rows whose `cuenta` is empty.
 */
final readonly class SaldoRubroFilters
{
    /** `ccpettipo_gasto.id` of investment. */
    public const string INVESTMENT = '3';

    public string $account;

    public string $project;

    public string $program;

    public function __construct(
        string $account,
        public string $source,
        public string $fiscalYear,
        public string $expenseType,
        public string $budgetSection,
        public string $paymentMethod,
        public string $expenseValidity,
        string $project = '',
        string $program = '',
    ) {
        $isInvestment = $expenseType === self::INVESTMENT;
        $this->account = $isInvestment ? '' : $account;
        $this->project = $isInvestment ? $project : '';
        $this->program = $isInvestment ? $program : '';
    }

    /**
     * @param  array<string, mixed>  $input  account, source, fiscal_year, expense_type,
     *                                       budget_section, payment_method, expense_validity,
     *                                       project, program
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        return new self(
            account: $text('account'),
            source: $text('source'),
            fiscalYear: $text('fiscal_year'),
            expenseType: $text('expense_type'),
            budgetSection: $text('budget_section'),
            paymentMethod: $text('payment_method'),
            expenseValidity: $text('expense_validity'),
            project: $text('project'),
            program: $text('program'),
        );
    }

    public function isInvestment(): bool
    {
        return $this->expenseType === self::INVESTMENT;
    }

    /**
     * Whether every value the balance needs is there, as the legacy screen
     * checked before asking for it (otherwise it showed 0).
     */
    public function isComplete(): bool
    {
        $common = [$this->source, $this->fiscalYear, $this->expenseType, $this->budgetSection, $this->paymentMethod, $this->expenseValidity];
        $own = $this->isInvestment() ? [$this->project, $this->program] : [$this->account];

        return ! in_array('', [...$common, ...$own], true);
    }

    /**
     * The values that make two lines draw on the same balance: the legacy
     * screen subtracted the lines already added with these values.
     */
    public function key(): string
    {
        return implode("\x1F", [
            $this->account, $this->project, $this->program, $this->source, $this->fiscalYear,
            $this->expenseType, $this->budgetSection, $this->paymentMethod, $this->expenseValidity,
        ]);
    }
}
