<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * A budget line of a CDP request (`plan_solicitud_cdp_det`): the budget
 * line it asks for (operating: section, payment method, expense validity,
 * account, source and CPC; investment: also the project, its programmatic
 * indicator and goal), its complementary classifiers and its value.
 *
 * An investment line is one with an indicator, as the request's PDF and the
 * CDP made from it read them (`tipo_presupuesto` of a line repeats the
 * request's, which is 3 for a mixed request).
 */
final readonly class LineaSolicitud
{
    /**
     * @param  string  $expenseValidity  `ccpet_vigenciadelgasto.codigo`
     * @param  string  $program  the programmatic indicator (MGA), '' on an operating line
     * @param  string  $project  the project's BPIN, '' on an operating line
     * @param  int  $projectId  `ccpproyectospresupuesto.id`, which the request stores
     * @param  string  $sectoralDetail  `ppto_codigos_sectoriales.codigo`
     * @param  string  $sectoralExpense  `cuipo_sec_prog_gastos.codigo`
     * @param  array<string, string>  $names  what the screen shows next to the codes
     * @param  int  $certificate  el certificado de proyecto del que sale (`contrasolicitudproyecto.codigo`), 0 si de ninguno
     */
    public function __construct(
        public string $budgetSection,
        public string $paymentMethod,
        public string $expenseValidity,
        public string $account,
        public string $source,
        public string $cpc,
        public float $value,
        public string $program = '',
        public string $project = '',
        public int $projectId = 0,
        public string $goal = '',
        public string $sectoralDetail = '0',
        public string $sectoralExpense = '0',
        public string $publicPolicy = '1',
        public array $names = [],
        public int $certificate = 0,
    ) {
    }

    /**
     * Reads a line the screen posts.
     *
     * @param  array<string, mixed>  $input  budget_section, payment_method, expense_validity,
     *                                       account, source, cpc, value, program, project,
     *                                       project_id, goal, sectoral_detail, sectoral_expense,
     *                                       public_policy, certificate
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key, string $default = ''): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : $default;
        $program = $text('program');
        $isInvestment = $program !== '';

        return new self(
            budgetSection: $text('budget_section'),
            paymentMethod: $text('payment_method'),
            expenseValidity: $text('expense_validity'),
            account: $text('account'),
            source: $text('source'),
            cpc: $text('cpc'),
            value: round((float) str_replace(',', '', $text('value', '0')), 2),
            program: $program,
            project: $isInvestment ? $text('project') : '',
            projectId: $isInvestment ? (int) $text('project_id', '0') : 0,
            goal: $isInvestment ? $text('goal') : '',
            sectoralDetail: $text('sectoral_detail', '0'),
            sectoralExpense: $text('sectoral_expense', '0'),
            publicPolicy: $text('public_policy', '1'),
            certificate: $isInvestment ? max(0, (int) $text('certificate', '0')) : 0,
        );
    }

    /**
     * @param  array<string, mixed>  $row  a `plan_solicitud_cdp_det` row with the project's code as `proyecto_codigo`
     * @param  array<string, string>  $names
     */
    public static function fromRow(array $row, array $names = []): self
    {
        $meta = trim((string) ($row['meta'] ?? ''));
        $isInvestment = trim((string) $row['indicador']) !== '';

        return new self(
            budgetSection: (string) $row['dependencia'],
            paymentMethod: (string) $row['medio_pago'],
            expenseValidity: (string) $row['id_vig_gasto'],
            account: trim((string) $row['cuenta']),
            source: trim((string) $row['fuente']),
            cpc: trim((string) $row['cpc']),
            value: (float) $row['valor'],
            program: trim((string) $row['indicador']),
            project: $isInvestment ? trim((string) ($row['proyecto_codigo'] ?? '')) : '',
            projectId: $isInvestment ? (int) $row['id_bpin'] : 0,
            goal: $isInvestment && $meta !== '0' ? $meta : '',
            sectoralDetail: (string) $row['id_detalle_sectorial'],
            sectoralExpense: (string) $row['id_sectorial_gasto'],
            publicPolicy: (string) $row['id_politica_publica'],
            names: $names,
            certificate: (int) ($row['certificado_id'] ?? 0),
        );
    }

    public function isInvestment(): bool
    {
        return $this->program !== '';
    }

    /**
     * The budget line whose balance the value takes: lines with the same key
     * share one balance.
     */
    public function budgetKey(): string
    {
        return implode('|', [
            $this->budgetSection, $this->paymentMethod, $this->expenseValidity, $this->isInvestment() ? '' : $this->account,
            $this->source, $this->program, $this->project, $this->goal,
        ]);
    }

    /**
     * Two lines are the same when every code matches, as the legacy screen
     * compared them before adding one (the value aside).
     */
    public function sameAs(self $other): bool
    {
        return $this->budgetKey() === $other->budgetKey()
            && $this->account === $other->account
            && $this->cpc === $other->cpc
            && $this->sectoralDetail === $other->sectoralDetail
            && $this->sectoralExpense === $other->sectoralExpense
            && $this->publicPolicy === $other->publicPolicy;
    }

    /**
     * The same line on another source, as the source list tries each one.
     */
    public function withSource(string $source): self
    {
        return new self(
            $this->budgetSection,
            $this->paymentMethod,
            $this->expenseValidity,
            $this->account,
            $source,
            $this->cpc,
            $this->value,
            $this->program,
            $this->project,
            $this->projectId,
            $this->goal,
            $this->sectoralDetail,
            $this->sectoralExpense,
            $this->publicPolicy,
            $this->names,
            $this->certificate,
        );
    }

    public function withValue(float $value): self
    {
        return new self(
            $this->budgetSection,
            $this->paymentMethod,
            $this->expenseValidity,
            $this->account,
            $this->source,
            $this->cpc,
            $value,
            $this->program,
            $this->project,
            $this->projectId,
            $this->goal,
            $this->sectoralDetail,
            $this->sectoralExpense,
            $this->publicPolicy,
            $this->names,
            $this->certificate,
        );
    }

    /**
     * The `plan_solicitud_cdp_det` row of the line.
     *
     * @return array<string, int|float|string>
     */
    public function toRow(int $requestId, int $budgetType): array
    {
        return [
            'id_solicitud_cdp' => $requestId, 'tipo_presupuesto' => $budgetType, 'dependencia' => $this->budgetSection,
            'medio_pago' => $this->paymentMethod, 'id_vig_gasto' => (int) $this->expenseValidity, 'cuenta' => $this->account,
            'fuente' => $this->source, 'cpc' => $this->cpc, 'indicador' => $this->program, 'id_bpin' => $this->projectId,
            'id_detalle_sectorial' => $this->sectoralDetail, 'id_politica_publica' => (int) $this->publicPolicy,
            'valor' => $this->value, 'id_sectorial_gasto' => $this->sectoralExpense, 'meta' => $this->goal,
            'certificado_id' => $this->certificate,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
