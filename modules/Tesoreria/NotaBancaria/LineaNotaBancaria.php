<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

/**
 * Una línea de la nota como la resolvió el servidor: la cuenta bancaria, el
 * gasto o ingreso con su cuenta contable y, si lo tiene, su rubro.
 */
final readonly class LineaNotaBancaria
{
    /** Con qué queda en el presupuesto de ingresos (`pptonotasbanppto`), siempre lo mismo. */
    public const string BUDGET_SECTION = '16';

    public const string BUDGET_MEDIUM = 'CSF';

    public const string BUDGET_EXPENSE_VALIDITY = '1';

    /**
     * @param  array{account: string, source: string, classifier: string}|null  $budget
     */
    public function __construct(
        public string $costCenter,
        public string $document,
        public CuentaBancaria $bankAccount,
        public GastoBancario $charge,
        public float $value,
        public ?array $budget,
    ) {
    }

    /**
     * Lo que registraría en el presupuesto, como lo lee
     * Modules\Tesoreria\IngresosInternos\RubroLiquidacion::budget().
     *
     * @return array{account: string, source: string, section: string, medium: string, expenseValidity: string, value: float}|null
     */
    public function budgetRow(): ?array
    {
        return $this->budget === null ? null : [
            'account' => $this->budget['account'],
            'source' => $this->budget['source'],
            'section' => self::BUDGET_SECTION,
            'medium' => self::BUDGET_MEDIUM,
            'expenseValidity' => self::BUDGET_EXPENSE_VALIDITY,
            'value' => $this->value,
        ];
    }
}
