<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use Modules\Tesoreria\Egreso\FormaPago;

/**
 * Un egreso guardado, para Ver y el PDF (ver EgresoNoPresupuestalRepository::find()).
 */
final readonly class EgresoNoPresupuestalDetail
{
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado'];

    /**
     * @param  string  $mode  EgresoNoPresupuestal::WITH_FUNDS o WITHOUT_FUNDS
     * @param  string  $paymentType  una de FormaPago; vacía en los viejos que no guardaron el número
     * @param  string  $account  la cuenta contable de la que salió el dinero
     * @param  string  $accountNumber  la cuenta en el banco; vacía si ya no existe o no fue por banco
     * @param  string  $payer  el banco, la caja o el medio de pago
     * @param  string  $document  el cheque o la transferencia
     * @param  float  $value  lo que se paga, sin descontar las retenciones
     * @param  list<array{kind: string, code: string, name: string, account: string, cost_center: string, cost_center_name: string, value: float}>  $lines
     * @param  list<array{id: string, code: string, name: string, value: float, is_own: bool}>  $withholdings
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     * @param  list<array{account: string, source: string, section: string, medium: string, expenseValidity: string, value: float}>  $budget  los rubros de ingresos que afectó
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $status,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $mode,
        public string $paymentType,
        public string $account,
        public string $accountNumber,
        public string $payer,
        public string $document,
        public string $mediumId,
        public string $resolution,
        public string $resolutionDate,
        public string $file,
        public float $value,
        public array $lines,
        public array $withholdings,
        public array $accountingEntries = [],
        public array $budget = [],
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function paymentLabel(): string
    {
        return FormaPago::LABELS[$this->paymentType] ?? 'Banco, sin número';
    }

    public function withheld(): float
    {
        return round(array_sum(array_column($this->withholdings, 'value')), 2);
    }

    public function net(): float
    {
        return round($this->value - $this->withheld(), 2);
    }

    /**
     * Si practicó retenciones propias y no afectó el presupuesto: los de antes
     * de diciembre de 2026 no lo escribían. Guardarlo otra vez lo escribe.
     */
    public function isBudgetPending(): bool
    {
        return $this->isActive() && $this->budget === [] && array_any($this->withholdings, static fn (array $line): bool => $line['is_own'] && $line['value'] > 0);
    }

    /**
     * Lo que suman las líneas. En algunos viejos es menos que el valor: la tabla
     * no admitía dos veces el mismo concepto y perdía el segundo.
     */
    public function linesTotal(): float
    {
        return round(array_sum(array_column($this->lines, 'value')), 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'fiscal_year' => substr($this->date, 0, 4),
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'mode' => $this->mode,
            'payment_type' => $this->paymentType,
            'payment_label' => $this->paymentLabel(),
            'account' => $this->account,
            'account_number' => $this->accountNumber,
            'payer' => $this->payer,
            'document' => $this->document,
            'medium_id' => $this->mediumId,
            'resolution' => $this->resolution,
            'resolution_date' => $this->resolutionDate,
            'file' => ArchivoResolucion::displayName($this->file),
            'value' => $this->value,
            'withheld' => $this->withheld(),
            'net' => $this->net(),
            'lines' => $this->lines,
            'lines_total' => $this->linesTotal(),
            'withholdings' => $this->withholdings,
            'budget_pending' => $this->isBudgetPending(),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
