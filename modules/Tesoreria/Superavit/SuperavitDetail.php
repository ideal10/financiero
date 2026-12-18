<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

/**
 * A stored surplus as Ver and the PDF show it.
 */
final readonly class SuperavitDetail
{
    /**
     * @param  list<array{id: int, account: string, source: string, expense_validity: string, classifier: string, surplus_classifier: string, value: float}>  $lines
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
