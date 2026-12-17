<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

/**
 * A row of the screen's table: an account and third party, with their names
 * (the legacy page left the third party name blank in the transfer), and
 * its debits, credits and balance (debits minus credits) in the month.
 */
final readonly class CostClosingBalance
{
    public function __construct(
        public string $account,
        public string $accountName,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $debits,
        public float $credits,
        public float $balance,
    ) {
    }

    /**
     * @return array{account: string, account_name: string, third_party: string, third_party_name: string, debits: float, credits: float, balance: float}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'account_name' => $this->accountName,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'debits' => $this->debits,
            'credits' => $this->credits,
            'balance' => $this->balance,
        ];
    }
}
