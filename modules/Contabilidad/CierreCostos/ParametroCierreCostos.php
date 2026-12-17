<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

/**
 * One row of the cost closing parameters (`contparametroscierrecostos`,
 * Parámetros Cierre de Costos): the accounts that start with
 * $accountToClose are closed into $closingAccount, whose balance the
 * transfer then moves to $transferAccount.
 */
final readonly class ParametroCierreCostos
{
    public function __construct(
        public string $accountToClose,
        public string $closingAccount,
        public string $transferAccount,
    ) {
    }
}
