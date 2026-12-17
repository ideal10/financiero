<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentaTercero;

/**
 * One account and third party with movements in the period: its opening
 * balance, the period's debits and credits and the closing balance.
 */
final readonly class AuxiliarCuentaTerceroLine
{
    public function __construct(
        public string $account,
        public string $accountName,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $openingBalance,
        public float $debits,
        public float $credits,
        public float $closingBalance,
    ) {
    }

    /**
     * @return array{account: string, account_name: string, third_party: string, third_party_name: string, opening_balance: float, debits: float, credits: float, closing_balance: float}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'account_name' => $this->accountName,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'opening_balance' => $this->openingBalance,
            'debits' => $this->debits,
            'credits' => $this->credits,
            'closing_balance' => $this->closingBalance,
        ];
    }
}
