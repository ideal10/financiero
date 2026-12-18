<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

/**
 * A bank note as Ver, Editar and the PDF show it.
 */
final readonly class NotaBancariaDetail
{
    public const array STATUSES = ['S' => 'Activa', 'N' => 'Anulada', 'R' => 'Reversada'];

    /**
     * @param  list<array{cost_center: string, cost_center_name: string, document: string, bank_account: string, bank: string, bank_name: string, charge: string, charge_type: string, charge_name: string, value: float}>  $lines
     * @param  array{date: string, reason: string, user: string}|null  $annulment
     * @param  list<array{account: string, name: string, third_party: string, cost_center: string, detail: string, debit: float, credit: float}>  $entries
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public string $concept,
        public string $movementType,
        public string $status,
        public string $createdBy,
        public array $lines,
        public ?array $annulment,
        public array $entries,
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
            'movement_type' => $this->movementType,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'created_by' => $this->createdBy,
            'lines' => $this->lines,
            'total' => $this->total(),
            'annulment' => $this->annulment,
            'entries' => $this->entries,
            'debit_total' => round(array_sum(array_column($this->entries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->entries, 'credit')), 2),
        ];
    }
}
