<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

/**
 * One account of the trial balance. $isAuxiliary tells an account that takes
 * vouchers (`cuentasnicsp.tipo = 'Auxiliar'`), the only kind with a ledger.
 */
final readonly class BalancePruebaLine
{
    public function __construct(
        public string $accountCode,
        public string $accountName,
        public float $openingBalance,
        public float $debits,
        public float $credits,
        public float $closingBalance,
        public bool $isAuxiliary = false,
    ) {
    }
}
