<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

/**
 * Un recaudo por transferencia SGR, como lo muestran Ver y el PDF.
 */
final readonly class RecaudoSgrDetail
{
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado', 'P' => 'Pago', 'R' => 'Reversado'];

    /**
     * @param  array{number: string, account: string, holder: string, holder_name: string}  $bank
     * @param  list<array{code: string, name: string, value: float}>  $lines
     * @param  list<array{code: string, name: string, value: float}>  $discounts
     * @param  list<array{account: string, name: string, value: float}>  $budget
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public string $concept,
        public string $destination,
        public string $costCenter,
        public string $costCenterName,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $status,
        public array $bank,
        public array $lines,
        public array $discounts,
        public array $budget,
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

    public function destinationLabel(): string
    {
        return NuevoRecaudoSgr::DESTINATIONS[$this->destination] ?? '';
    }

    /**
     * La suma de los ingresos, como el Total de la página vieja (no el
     * `valortotal` de la cabecera).
     */
    public function total(): float
    {
        return round(array_sum(array_column($this->lines, 'value')), 2);
    }

    public function discountsTotal(): float
    {
        return round(array_sum(array_column($this->discounts, 'value')), 2);
    }

    public function budgetTotal(): float
    {
        return round(array_sum(array_column($this->budget, 'value')), 2);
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
            'destination' => $this->destination,
            'destination_label' => $this->destinationLabel(),
            'cost_center' => $this->costCenter,
            'cost_center_name' => $this->costCenterName,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'bank' => $this->bank,
            'lines' => $this->lines,
            'total' => $this->total(),
            'discounts' => $this->discounts,
            'discounts_total' => $this->discountsTotal(),
            'budget' => $this->budget,
            'budget_total' => $this->budgetTotal(),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
