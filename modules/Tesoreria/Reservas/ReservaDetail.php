<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

/**
 * A stored reserve collection as Ver and the PDF show it.
 */
final readonly class ReservaDetail
{
    /**
     * @param  list<array{id: int, account: string, source: string, expense_validity: string, payment_method: string, value: float}>  $lines
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public int $agreement,
        public string $agreementName,
        public string $concept,
        public float $total,
        public string $status,
        public array $lines,
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function statusLabel(): string
    {
        return $this->isActive() ? 'Activo' : 'Anulado';
    }

    public function linesTotal(): float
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
            'agreement' => $this->agreement,
            'agreement_name' => $this->agreementName,
            'concept' => $this->concept,
            'total' => $this->total,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'lines' => $this->lines,
            'lines_total' => $this->linesTotal(),
        ];
    }
}
