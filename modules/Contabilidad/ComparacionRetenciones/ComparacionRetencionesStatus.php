<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRetenciones;

use Modules\Contabilidad\EstadoComprobantes\ComparacionStatus;

/**
 * The colour a row of the Comparar retenciones - contabilidad report takes,
 * as the legacy screens painted it. Which statuses a row can take depends on
 * the mode (see ComparacionRetencionesMode::statuses()).
 */
enum ComparacionRetencionesStatus: string implements ComparacionStatus
{
    /** Treasury and accounting agree. */
    case Matching = '';

    /** Diferencias: the totals or the withholdings differ (the legacy yellow). */
    case Difference = 'difference';

    /** Reversado: the order's status is R (the legacy orange, only in the obligations). */
    case Reversed = 'reversed';

    /** SSF: the totals differ and the order is paid without funds (the legacy teal, only in the disbursements). */
    case WithoutFunds = 'without_funds';

    /**
     * The legacy rule of each mode, in its order.
     *
     * - Obligations: reversed when the order's status is R; otherwise a
     *   difference when the treasury total is not the accounting total, or
     *   the order's withholdings are not the accounting ones, compared as they
     *   are (loosely, without rounding).
     * - Disbursements: reversed when `$reversalMarker` is R (it never is, see
     *   WithholdingComparisonCalculator); otherwise, when either pair differs
     *   rounded to cents, SSF if the payment method is not 1 and a difference
     *   if it is.
     *
     * @param  string  $reversalMarker  what the legacy page compared with R: the order's status in the obligations, its id in the disbursements
     * @param  int|float|string  $paymentMethod  the order's payment method (1 is with funds)
     */
    public static function resolve(
        ComparacionRetencionesMode $mode,
        string $reversalMarker,
        float $treasuryTotal,
        float $voucherTotal,
        float $treasuryWithholdings,
        float $voucherWithholdings,
        int|float|string $paymentMethod,
    ): self {
        if ($reversalMarker == 'R') {
            return self::Reversed;
        }

        if ($mode === ComparacionRetencionesMode::Payable) {
            return $treasuryTotal != $voucherTotal || $treasuryWithholdings != $voucherWithholdings ? self::Difference : self::Matching;
        }

        if (round($treasuryTotal, 2) != round($voucherTotal, 2) || round($treasuryWithholdings, 2) != round($voucherWithholdings, 2)) {
            return $paymentMethod != 1 ? self::WithoutFunds : self::Difference;
        }

        return self::Matching;
    }

    /**
     * The label of the status in the legend and the Excel, blank for the rows that match.
     */
    public function label(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'Diferencias',
            self::Reversed => 'Reversado',
            self::WithoutFunds => 'SSF',
        };
    }

    /**
     * {@inheritDoc}
     */
    public function tone(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'warning',
            self::Reversed => 'info',
            self::WithoutFunds => 'success',
        };
    }
}
