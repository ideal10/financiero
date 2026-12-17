<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentas;

use Modules\Contabilidad\AuxiliarCuenta\AccountLedgerEntry;
use Modules\Contabilidad\AuxiliarCuenta\AccountLedgerResult;

/**
 * The Auxiliar de varias cuentas report: the accounts with entries in the
 * period, in the legacy order, and the debit and credit totals. As on the
 * legacy screen there are no balance totals: its row showed 0.00 under both
 * balance columns.
 */
final readonly class AccountRangeLedgerResult
{
    /**
     * @param  list<AccountRangeLedgerAccount>  $accounts
     */
    public function __construct(
        public array $accounts,
        public float $totalDebits,
        public float $totalCredits,
    ) {
    }

    /**
     * Every entry of every account, in the report's order.
     *
     * @return list<AccountLedgerEntry>
     */
    public function entries(): array
    {
        return array_merge([], ...array_map(fn (AccountRangeLedgerAccount $account): array => $account->entries, $this->accounts));
    }

    /**
     * Every entry as one ledger, without the balances a single account has.
     */
    public function asLedger(): AccountLedgerResult
    {
        return new AccountLedgerResult('', '', 0.0, $this->entries(), $this->totalDebits, $this->totalCredits, 0.0);
    }

    /**
     * @return array{accounts: list<array<string, mixed>>, total_debits: float, total_credits: float}
     */
    public function toArray(): array
    {
        return [
            'accounts' => array_map(fn (AccountRangeLedgerAccount $account): array => $account->toArray(), $this->accounts),
            'total_debits' => $this->totalDebits,
            'total_credits' => $this->totalCredits,
        ];
    }
}
