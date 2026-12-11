<?php

declare(strict_types=1);

namespace App\Accounting\CostClosing;

/**
 * One row of the cost closing parameters (`contparametroscierrecostos`,
 * Parámetros Cierre de Costos): the accounts that start with
 * $accountToClose are closed into $closingAccount, whose balance the
 * transfer then moves to $transferAccount.
 */
final readonly class CostClosingParameter
{
    public function __construct(
        public string $accountToClose,
        public string $closingAccount,
        public string $transferAccount,
    ) {
    }
}
