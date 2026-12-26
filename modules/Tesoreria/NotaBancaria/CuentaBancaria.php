<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

/**
 * A treasury bank account (`tesobancosctas`): its number at the bank, its
 * accounting account and the bank (the third party that owns it).
 */
final readonly class CuentaBancaria
{
    public function __construct(
        public string $number,
        public string $account,
        public string $accountName,
        public string $bank,
        public string $bankName,
        public string $type,
    ) {
    }

    /**
     * @return array{number: string, account: string, account_name: string, holder: string, holder_name: string, type: string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'account' => $this->account,
            'account_name' => $this->accountName,
            'holder' => $this->bank,
            'holder_name' => $this->bankName,
            'type' => $this->type,
        ];
    }
}
