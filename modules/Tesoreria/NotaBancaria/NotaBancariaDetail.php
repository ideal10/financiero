<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

/**
 * Una nota bancaria guardada, como la muestran Ver y el PDF.
 */
final readonly class NotaBancariaDetail
{
    public const array STATUSES = ['S' => 'Activa', 'N' => 'Anulada', 'R' => 'Reversada'];

    /**
     * @param  string  $status  una de STATUSES
     * @param  list<array{cost_center: string, cost_center_name: string, document: string, bank_account: string, account: string, bank: string, bank_name: string, charge: string, charge_type: string, charge_name: string, value: float}>  $lines  account: la contable, vacía si la cuenta ya no existe
     * @param  array{date: string, reason: string, user: string}|null  $annulment
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     * @param  list<array{account: string, source: string, section: string, medium: string, expenseValidity: string, value: float}>  $budget  lo que registró en el presupuesto de ingresos
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public string $concept,
        public string $status,
        public string $createdBy,
        public array $lines,
        public ?array $annulment,
        public array $accountingEntries,
        public array $budget = [],
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? 'Anulada';
    }

    public function total(): float
    {
        return round(array_sum(array_column($this->lines, 'value')), 2);
    }

    /** Lo que el banco cobró. */
    public function expenses(): float
    {
        return $this->sum(isExpense: true);
    }

    /** Lo que el banco abonó. */
    public function incomes(): float
    {
        return $this->sum(isExpense: false);
    }

    public function debitTotal(): float
    {
        return round(array_sum(array_column($this->accountingEntries, 'debit')), 2);
    }

    public function creditTotal(): float
    {
        return round(array_sum(array_column($this->accountingEntries, 'credit')), 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'concept' => $this->concept,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'lines' => $this->lines,
            'total' => $this->total(),
            'expenses' => $this->expenses(),
            'incomes' => $this->incomes(),
            'annulment' => $this->isActive() ? null : $this->annulment,
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => $this->debitTotal(),
            'credit_total' => $this->creditTotal(),
        ];
    }

    private function sum(bool $isExpense): float
    {
        return round(array_sum(array_column(array_filter(
            $this->lines,
            static fn (array $line): bool => ($line['charge_type'] === GastoBancario::EXPENSE) === $isExpense,
        ), 'value')), 2);
    }
}
