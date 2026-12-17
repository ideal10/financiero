<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

/**
 * A step of the cost closing: the balances it shows, the voucher lines they
 * give and, for the closing of the accounts, the totals the legacy screen
 * added under the table (the transfer showed none).
 */
final readonly class CostClosingResult
{
    /**
     * @param  list<CostClosingBalance>  $balances
     * @param  list<CostClosingLine>  $lines
     * @param  array{debits: float, credits: float, balance: float}|null  $totals
     */
    public function __construct(
        public array $balances,
        public array $lines,
        public ?array $totals = null,
    ) {
    }

    /**
     * @return array{balances: list<array<string, mixed>>, lines: list<array<string, mixed>>, totals: array{debits: float, credits: float, balance: float}|null}
     */
    public function toArray(): array
    {
        return [
            'balances' => array_map(fn (CostClosingBalance $balance): array => $balance->toArray(), $this->balances),
            'lines' => array_map(fn (CostClosingLine $line): array => $line->toArray(), $this->lines),
            'totals' => $this->totals,
        ];
    }
}
