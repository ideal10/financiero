<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

/**
 * Una distribución CONPES como la muestran Ver, Editar y el PDF.
 */
final readonly class DistribucionConpesDetail
{
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado'];

    /**
     * @param  list<array{movement: string, movement_label: string, income: string, income_name: string, third_party: string, third_party_name: string, cost_center: string, cost_center_name: string, value: float}>  $lines
     * @param  list<array{account: string, name: string, third_party: string, cost_center: string, detail: string, debit: float, credit: float}>  $entries
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public string $concept,
        public string $status,
        public array $lines,
        public array $entries,
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? 'Anulado';
    }

    public function total(): float
    {
        return array_sum(array_column($this->lines, 'value'));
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
            'entries' => $this->entries,
            'debit_total' => round(array_sum(array_column($this->entries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->entries, 'credit')), 2),
        ];
    }
}
