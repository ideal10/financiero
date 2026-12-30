<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionBancoEgresoNomina;

use Modules\Contabilidad\EstadoComprobantes\ComparacionStatus;

/**
 * The colour a row of the Comparar valor banco - egreso nómina neto report
 * takes, as the legacy screen painted it (it had no legend).
 */
enum ComparacionBancoEgresoNominaStatus: string implements ComparacionStatus
{
    /** Treasury and accounting agree. */
    case Matching = '';

    /** Diferencias: the amounts differ (the legacy yellow). */
    case Difference = 'difference';

    /**
     * Estado distinto: the disbursement's status is not that of its voucher
     * (S with an active voucher, N without one); every reversed disbursement
     * falls here (the legacy purple).
     */
    case StatusMismatch = 'status_mismatch';

    /** SSF: a disbursement without fund transfer (the legacy green). */
    case WithoutFunds = 'without_funds';

    /**
     * The label of the status in the Excel, blank for the rows that match.
     */
    public function label(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'Diferencias',
            self::StatusMismatch => 'Estado distinto',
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
            self::StatusMismatch => 'info',
            self::WithoutFunds => 'success',
        };
    }
}
