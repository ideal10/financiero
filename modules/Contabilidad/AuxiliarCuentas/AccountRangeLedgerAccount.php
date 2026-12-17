<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentas;

use Modules\Contabilidad\AuxiliarCuenta\AccountLedgerEntry;

/**
 * One account of the Auxiliar de varias cuentas report: the account, the
 * name its heading row shows, and its entries with the running balance.
 */
final readonly class AccountRangeLedgerAccount
{
    /**
     * @param  string  $name  as the legacy `buscacuentacont()` gave it: from the old chart only
     * @param  list<AccountLedgerEntry>  $entries
     */
    public function __construct(
        public string $account,
        public string $name,
        public array $entries,
    ) {
    }

    /**
     * @return array{account: string, name: string, entries: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'name' => $this->name,
            'entries' => array_map(fn (AccountLedgerEntry $entry): array => $entry->toArray(), $this->entries),
        ];
    }
}
