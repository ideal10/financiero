<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

/**
 * A reversed liquidation as Ver shows it: the liquidation, the reversal's
 * date and concept, the liquidation's lines and the reversal voucher's.
 */
final readonly class Reversion
{
    /**
     * @param  list<array{code: string, name: string, value: float}>  $lines
     * @param  list<array{account: string, name: string, third_party: string, cost_center: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public function __construct(
        public Liquidacion $liquidation,
        public string $date,
        public string $concept,
        public array $lines,
        public array $accountingEntries,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->liquidation->toArray(),
            'reversal_date' => $this->date,
            'reversal_concept' => $this->concept,
            'lines' => $this->lines,
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
