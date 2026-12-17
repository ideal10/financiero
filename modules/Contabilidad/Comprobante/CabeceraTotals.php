<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

/**
 * How a voucher header fills its totals (`total`, `total_debito`,
 * `total_credito`), which the modules have always done differently and the
 * reports read as they were written. `diferencia` is always 0, since a
 * voucher is only written balanced.
 */
enum CabeceraTotals
{
    /** Every total 0: the voucher screens and the closings. */
    case Zero;

    /** `total` 0, the debits and credits added up: most Treasury documents. */
    case DebitCredit;

    /** `total` and `total_debito` the debits, `total_credito` the credits: property tax and AMS payments. */
    case Full;

    /**
     * @return array{total: float, debit: float, credit: float}
     */
    public function values(float $debits, float $credits): array
    {
        return match ($this) {
            self::Zero => ['total' => 0.0, 'debit' => 0.0, 'credit' => 0.0],
            self::DebitCredit => ['total' => 0.0, 'debit' => $debits, 'credit' => $credits],
            self::Full => ['total' => $debits, 'debit' => $debits, 'credit' => $credits],
        };
    }
}
