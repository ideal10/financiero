<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * A line of a new CDP básico, as the screen adds it to the table: the
 * expense type, the budget line (account, or project and programmatic
 * indicator for investment), the source, the CPC, DIVIPOLA and CHIP
 * classifiers and the value.
 */
final readonly class CdpBasicoLine
{
    public function __construct(
        public string $expenseType,
        public string $budgetSection,
        public string $paymentMethod,
        public string $expenseValidity,
        public string $account,
        public string $source,
        public float $value,
        public string $project = '',
        public string $program = '',
        public string $cpc = '',
        public string $divipola = '',
        public string $chip = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  expense_type, budget_section, payment_method,
     *                                       expense_validity, account, source, value, project,
     *                                       program, cpc, divipola, chip
     *
     * @throws InvalidCdpBasico
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $line = new self(
            expenseType: $text('expense_type'),
            budgetSection: $text('budget_section'),
            paymentMethod: $text('payment_method'),
            expenseValidity: $text('expense_validity'),
            account: $text('account'),
            source: $text('source'),
            value: is_numeric($text('value')) ? (float) $text('value') : 0.0,
            project: $text('project'),
            program: $text('program'),
            cpc: $text('cpc'),
            divipola: $text('divipola'),
            chip: $text('chip'),
        );
        $line->assertComplete();

        return $line;
    }

    /**
     * The `ccpetcdp_detalle` row of the line in a CDP's creation (201),
     * with the empty values the legacy INSERT left to the server; the
     * expense type is stored by name, cut to 15 characters.
     *
     * @return array<string, mixed>
     */
    public function detailRow(string $fiscalYear, int $number, string $expenseTypeName): array
    {
        return [
            'vigencia' => $fiscalYear, 'consvigencia' => $number, 'valor' => $this->value, 'estado' => 'S', 'saldo' => $this->value,
            'saldo_liberado' => 0, 'tipo_mov' => '201', 'codigo_politicap' => '', 'meta' => '',
            'cuenta' => $this->account, 'productoservicio' => $this->cpc, 'fuente' => $this->source, 'indicador_producto' => $this->program,
            'medio_pago' => $this->paymentMethod, 'codigo_vigenciag' => $this->expenseValidity, 'bpim' => $this->project,
            'seccion_presupuestal' => $this->budgetSection, 'tipo_gasto' => mb_substr($expenseTypeName, 0, 15),
            'divipola' => $this->divipola, 'chip' => $this->chip,
        ];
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
     * What makes two lines the same for the screen: everything but the
     * DIVIPOLA, the CHIP and the value (comparaArrays dropped the last
     * three columns).
     */
    public function duplicateKey(): string
    {
        return implode("\x1F", [
            $this->expenseType, $this->budgetSection, $this->paymentMethod, $this->expenseValidity,
            $this->project, $this->program, $this->account, $this->source, $this->cpc,
        ]);
    }

    /**
     * The checks agregarDetalle made before adding a line, in its order and
     * with its messages.
     *
     * @throws InvalidCdpBasico
     */
    private function assertComplete(): void
    {
        $checks = [
            [$this->expenseType, 'Falta escoger el tipo de gasto.'],
            [$this->budgetSection, 'Falta escoger la sección presupuestal.'],
            [$this->paymentMethod, 'Falta escoger el medio de pago.'],
            [$this->expenseValidity, 'Falta escoger la vigencia del gasto.'],
            [$this->account, 'Falta escoger la cuenta presupuestal CCPET.'],
            [$this->source, 'Falta escoger la fuente.'],
        ];
        foreach ($checks as [$value, $message]) {
            if ($value === '') {
                throw new InvalidCdpBasico($message);
            }
        }
        if ($this->value <= 0) {
            throw new InvalidCdpBasico('Falta digitar el valor.');
        }
        if ($this->isInvestment() && $this->project === '') {
            throw new InvalidCdpBasico('Falta escoger el proyecto de inversión.');
        }
        if ($this->isInvestment() && $this->program === '') {
            throw new InvalidCdpBasico('Falta escoger el indicador programático MGA.');
        }
        if ($this->divipola === '') {
            throw new InvalidCdpBasico('Falta escoger el código DIVIPOLA.');
        }
        if ($this->chip === '') {
            throw new InvalidCdpBasico('Falta escoger el código CHIP.');
        }
    }
}
