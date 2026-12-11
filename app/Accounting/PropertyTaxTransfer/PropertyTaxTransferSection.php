<?php

declare(strict_types=1);

namespace App\Accounting\PropertyTaxTransfer;

/**
 * The part of the table under one issuing account: the account and its
 * name, as the legacy screen titled it, and its balances by third party.
 */
final readonly class PropertyTaxTransferSection
{
    /**
     * @param  list<PropertyTaxTransferBalance>  $balances
     */
    public function __construct(
        public string $account,
        public string $accountName,
        public array $balances,
    ) {
    }

    /**
     * @return array{account: string, account_name: string, balances: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'account_name' => $this->accountName,
            'balances' => array_map(fn (PropertyTaxTransferBalance $balance): array => $balance->toArray(), $this->balances),
        ];
    }
}
