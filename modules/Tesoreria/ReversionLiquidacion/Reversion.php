<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

/**
 * Una liquidación reversada como la muestran Ver y el PDF: la liquidación con
 * su detalle, la fecha y el concepto de la reversión y su comprobante.
 */
final readonly class Reversion
{
    /**
     * @param  string  $date  la de la reversión
     * @param  string  $concept  el de la reversión
     * @param  list<array{code: string, name: string, value: float}>  $lines
     * @param  list<array{account: string, name: string, third_party: string, cost_center: string, detail: string, debit: float, credit: float}>  $accountingEntries
     * @param  bool  $hasActiveVoucher  si el comprobante de la reversión está activo
     */
    public function __construct(
        public Liquidacion $liquidation,
        public string $date,
        public string $concept,
        public array $lines,
        public array $accountingEntries,
        public bool $hasActiveVoucher = true,
    ) {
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
     * El documento de Ver: su número es el de la liquidación y su fecha, la de la reversión.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->liquidation->toArray(),
            'date' => $this->date,
            'concept' => $this->concept,
            'status' => 'R',
            'status_label' => 'Reversada',
            'liquidation_date' => $this->liquidation->date,
            'liquidation_concept' => $this->liquidation->concept,
            'lines' => $this->lines,
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => $this->debitTotal(),
            'credit_total' => $this->creditTotal(),
            'has_active_voucher' => $this->hasActiveVoucher,
        ];
    }
}
