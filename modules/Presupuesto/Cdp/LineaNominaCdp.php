<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * Lo que se certifica de un funcionario por un pago o un aporte: una fila
 * de `ccpetcdp_proyecto_aux`. Las líneas del mismo rubro y fuente se suman
 * en una sola línea del CDP (rubroKey() con la fuente y la meta).
 */
final readonly class LineaNominaCdp
{
    public const string OPERATING = 'F';

    public const string INVESTMENT = 'I';

    /** Lo que guarda `ccpetcdp_detalle.tipo_gasto` (15 caracteres). */
    private const array EXPENSE_NAMES = [self::OPERATING => 'Funcionamiento', self::INVESTMENT => 'Inversion'];

    private const string COMMERCIAL_NAME = 'Gastos de opera';

    /** `ccpettipo_gasto.id` de funcionamiento, para el saldo. */
    private const string OPERATING_BUDGET = '1';

    public const string PAYMENT_METHOD = 'CSF';

    public const string EXPENSE_VALIDITY = '1';

    /**
     * @param  string  $key  identifica la línea en la nómina: contrato, tipo de pago y parte del contrato
     * @param  string  $paymentCode  tipo de pago, o el código del aporte con su letra (S26, P25, F28…)
     * @param  string  $problem  por qué no se puede certificar, vacío si se puede
     */
    public function __construct(
        public string $key,
        public string $contractId,
        public string $document,
        public string $employeeName,
        public string $paymentCode,
        public string $paymentName,
        public float $value,
        public string $budgetSection,
        public string $costCenter,
        public string $expenseType,
        public string $account,
        public string $project,
        public string $program,
        public string $goal,
        public string $source,
        public string $problem = '',
    ) {
    }

    public function withSource(string $source): self
    {
        return new self(...[...get_object_vars($this), 'source' => $source]);
    }

    /**
     * La parte de la línea que se carga a esa cuenta y fuente.
     */
    public function withPart(ParteNominaCdp $part): self
    {
        return new self(...[...get_object_vars($this), 'account' => $part->account, 'source' => $part->source, 'value' => $part->value]);
    }

    public function withAccount(string $account): self
    {
        return new self(...[...get_object_vars($this), 'account' => $account, 'source' => '']);
    }

    public function isInvestment(): bool
    {
        return $this->expenseType === self::INVESTMENT;
    }

    public function expenseTypeName(): string
    {
        return self::EXPENSE_NAMES[$this->expenseType] ?? self::COMMERCIAL_NAME;
    }

    /**
     * El rubro sin la fuente, que es lo que el usuario escoge.
     */
    public function rubroKey(): string
    {
        return implode('|', [$this->budgetSection, $this->expenseType, $this->account, $this->project, $this->program]);
    }

    /**
     * Las líneas que gastan del mismo saldo cuando tienen la misma fuente:
     * en inversión el saldo es del proyecto y su indicador, no de la cuenta.
     */
    public function balanceKey(): string
    {
        return implode('|', $this->isInvestment()
            ? [$this->budgetSection, $this->project, $this->program]
            : [$this->budgetSection, $this->account]);
    }

    public function balanceFilters(string $fiscalYear, ?string $source = null): SaldoRubroFilters
    {
        return new SaldoRubroFilters(
            account: $this->account,
            source: $source ?? $this->source,
            fiscalYear: $fiscalYear,
            expenseType: $this->isInvestment() ? SaldoRubroFilters::INVESTMENT : self::OPERATING_BUDGET,
            budgetSection: $this->budgetSection,
            paymentMethod: self::PAYMENT_METHOD,
            expenseValidity: self::EXPENSE_VALIDITY,
            project: $this->project,
            program: $this->program,
        );
    }

    /**
     * @return array<string, float|string>
     */
    public function toArray(): array
    {
        return [...get_object_vars($this), 'rubro' => $this->rubroKey(), 'balanceKey' => $this->balanceKey()];
    }
}
