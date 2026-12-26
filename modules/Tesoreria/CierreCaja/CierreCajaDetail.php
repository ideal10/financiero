<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

/**
 * Un cierre guardado, para Ver, el PDF y el Excel (ver
 * CierreCajaRepository::find()). Los valores son los del momento del cierre.
 */
final readonly class CierreCajaDetail
{
    public const array STATUSES = ['S' => 'Cerrado', 'N' => 'Anulado'];

    /**
     * @param  string  $date  el día que se cerró
     * @param  string  $recordedOn  cuándo se hizo el cierre
     * @param  string  $user  quién lo hizo; vacío en los de antes, que no lo guardaban
     * @param  list<array{code: string, name: string, value: float}>  $incomes
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $recordedOn,
        public string $fiscalYear,
        public string $status,
        public float $bills,
        public float $coins,
        public float $checks,
        public float $deposits,
        public float $collected,
        public float $cash,
        public float $bank,
        public float $propertyTax,
        public float $industry,
        public float $other,
        public string $user = '',
        public string $observation = '',
        public array $incomes = [],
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

    public function countedCash(): float
    {
        return round($this->bills + $this->coins + $this->checks, 2);
    }

    public function counted(): float
    {
        return round($this->countedCash() + $this->deposits, 2);
    }

    /** Lo contado menos lo recaudado: positiva si sobra, negativa si falta. */
    public function difference(): float
    {
        return round($this->counted() - $this->collected, 2);
    }

    public function incomesTotal(): float
    {
        return round(array_sum(array_column($this->incomes, 'value')), 2);
    }

    /**
     * Si los recibos del día ya no suman lo que se cerró: se registraron,
     * cambiaron o anularon después.
     */
    public function isOutdatedBy(RecaudoDia $day): bool
    {
        return abs($day->total() - $this->collected) >= 0.01;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'recorded_on' => $this->recordedOn,
            'fiscal_year' => $this->fiscalYear,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'bills' => $this->bills,
            'coins' => $this->coins,
            'checks' => $this->checks,
            'deposits' => $this->deposits,
            'counted_cash' => $this->countedCash(),
            'counted' => $this->counted(),
            'collected' => $this->collected,
            'cash' => $this->cash,
            'bank' => $this->bank,
            'property_tax' => $this->propertyTax,
            'industry' => $this->industry,
            'other' => $this->other,
            'difference' => $this->difference(),
            'user' => $this->user,
            'observation' => $this->observation,
            'incomes' => $this->incomes,
            'incomes_total' => $this->incomesTotal(),
        ];
    }
}
