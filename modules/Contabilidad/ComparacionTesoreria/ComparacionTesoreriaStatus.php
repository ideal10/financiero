<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionTesoreria;

use Modules\Contabilidad\EstadoComprobantes\ComparacionStatus;

/**
 * The colour a row of the Comparar ... - contabilidad reports takes, as the
 * legacy screens painted it (they had no legend).
 */
enum ComparacionTesoreriaStatus: string implements ComparacionStatus
{
    /** Treasury and accounting agree and both are active. */
    case Matching = '';

    /** Diferencias: both are active but the amounts differ (the legacy yellow). */
    case Difference = 'difference';

    /** Anulado: both are annulled and the amounts agree (the legacy red text). */
    case Annulled = 'annulled';

    /**
     * Estado distinto: any other pair of states, whatever the amounts, and
     * annulled documents whose amounts differ (the legacy purple).
     */
    case StatusMismatch = 'status_mismatch';

    /**
     * The legacy rule, in its order: the treasury status followed by the
     * voucher's S/N is SS (agree or differ) or NN (annulled when the amounts
     * agree); anything else is a mismatch. The difference is compared as the
     * legacy script did, loosely against zero.
     */
    public static function resolve(string $treasuryStatus, bool $isVoucherActive, float $difference): self
    {
        $states = $treasuryStatus.($isVoucherActive ? 'S' : 'N');

        if ($states === 'SS') {
            return $difference == 0 ? self::Matching : self::Difference;
        }

        if ($states === 'NN' && $difference == 0) {
            return self::Annulled;
        }

        return self::StatusMismatch;
    }

    /**
     * The label of the status in the legend and the Excel, blank for the rows that match.
     */
    public function label(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'Diferencias',
            self::Annulled => 'Anulado',
            self::StatusMismatch => 'Estado distinto',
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
            self::Annulled => 'danger',
            self::StatusMismatch => 'info',
        };
    }
}
