<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * A 201 CDP header as the search lists it, with its balance.
 */
final readonly class CdpEncontrado
{
    /**
     * @param  string  $date  d/m/Y, as the legacy query formatted it
     * @param  float  $value  the header's value, rounded to 2 decimals
     * @param  float  $headerBalance  `ccpetcdp.saldo`, which the legacy export printed
     * @param  float  $balance  the CDP's balance (see BusquedaCdpQuery::balances()), rounded to 2 decimals
     * @param  bool  $isSpent  the unrounded balance is exactly 0, the test the legacy page used to mark it C
     */
    public function __construct(
        public string $fiscalYear,
        public int $number,
        public string $date,
        public float $value,
        public string $status,
        public string $requestedBy,
        public string $purpose,
        public float $headerBalance,
        public float $balance,
        public bool $isSpent,
    ) {
    }

    /**
     * Whether the screen offers to annul it: active, with nothing used or reversed.
     */
    public function canBeAnnulled(): bool
    {
        return $this->status === 'S' && $this->balance > 0 && $this->value === $this->balance;
    }

    /**
     * @return array{fiscalYear: string, number: int, date: string, value: float, status: string, requestedBy: string, purpose: string, headerBalance: float, balance: float, canBeAnnulled: bool}
     */
    public function toArray(): array
    {
        return [
            'fiscalYear' => $this->fiscalYear, 'number' => $this->number, 'date' => $this->date, 'value' => $this->value,
            'status' => $this->status, 'requestedBy' => $this->requestedBy, 'purpose' => $this->purpose,
            'headerBalance' => $this->headerBalance, 'balance' => $this->balance, 'canBeAnnulled' => $this->canBeAnnulled(),
        ];
    }
}
