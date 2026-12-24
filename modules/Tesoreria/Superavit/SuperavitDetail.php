<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

/**
 * Un superávit guardado, como lo muestran Ver y el PDF.
 */
final readonly class SuperavitDetail
{
    public const string ACTIVE = 'S';

    /** Los estados que ofrece Buscar. */
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado'];

    /**
     * @param  string  $agreementLabel  "Decreto 44 de 2026", vacío si el acto ya no existe
     * @param  list<array{id: int, account: string, source: string, section: string, payment_method: string, expense_validity: string, classifier: string, surplus_classifier: string, value: float}>  $lines
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public int $agreement,
        public string $agreementLabel,
        public string $agreementName,
        public string $agreementDate,
        public string $concept,
        public float $total,
        public string $status,
        public array $lines,
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }

    public function linesTotal(): float
    {
        return round((float) array_sum(array_column($this->lines, 'value')), 2);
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
            'agreement_label' => $this->agreementLabel,
            'agreement_name' => $this->agreementName,
            'agreement_date' => $this->agreementDate,
            'concept' => $this->concept,
            'total' => $this->total,
            'status' => $this->status,
            'status_label' => self::statusLabel($this->status),
            'lines' => array_map(static fn (array $line): array => $line + ['is_balance' => AdicionIngreso::isBalanceResource($line['account'])], $this->lines),
            'lines_total' => $this->linesTotal(),
        ];
    }
}
