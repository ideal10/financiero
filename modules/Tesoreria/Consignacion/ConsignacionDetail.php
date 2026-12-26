<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Consignacion;

/**
 * Una consignación guardada, para Ver y el PDF (ver ConsignacionRepository::find()).
 */
final readonly class ConsignacionDetail
{
    public const array STATUSES = ['S' => 'Activa', 'N' => 'Anulada'];

    /**
     * @param  list<array{transaction: string, cost_center: string, cost_center_name: string, account: string, account_number: string, holder: string, holder_name: string, value: float}>  $lines  account es la cuenta contable del banco, vacía si ya no está activa
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public string $status,
        public string $concept,
        public array $lines,
        public array $accountingEntries = [],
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

    public function total(): float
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
            'fiscal_year' => $this->fiscalYear,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'concept' => $this->concept,
            'lines' => $this->lines,
            'total' => $this->total(),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
