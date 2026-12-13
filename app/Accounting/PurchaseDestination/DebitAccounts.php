<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

/**
 * Which debit accounts a budget line may post to, besides what its
 * accounting concept offers.
 */
final class DebitAccounts
{
    /**
     * Every account outside group 55 (public social spending) is allowed.
     * A 55 account is allowed only when its first four digits belong to the
     * line's sector, unless the line is not an investment line (its budget
     * account does not start with 2.3) or its purchase destination is not 00.
     *
     * @param  list<string>  $sectorAccounts  the four-digit accounts of the line's sector (`ccpet_cuentasectores`)
     */
    public static function allowed(string $account, string $budgetAccount, string $destination, array $sectorAccounts): bool
    {
        return substr($account, 0, 2) !== '55'
            || in_array(substr($account, 0, 4), $sectorAccounts, true)
            || substr($budgetAccount, 0, 3) !== '2.3'
            || $destination !== '00';
    }
}
