<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionBancoEgreso;

use Modules\Contabilidad\EstadoComprobantes\ComparacionStatus;

/**
 * The colour a row of the Comparar valor banco - egreso neto report takes,
 * from the legacy screen's legend (Convenciones).
 */
enum ComparacionBancoEgresoStatus: string implements ComparacionStatus
{
    /** Treasury and accounting agree. */
    case Matching = '';

    /** Diferencias: the amounts differ. */
    case Difference = 'difference';

    /** Reversado: a reversed disbursement whose voucher is active. */
    case Reversed = 'reversed';

    /** Anulado: an annulled disbursement, or a voucher that is not active or does not exist. */
    case Annulled = 'annulled';

    /** SSF: a payment order without fund transfer (sin situación de fondos). */
    case WithoutFunds = 'without_funds';

    /**
     * {@inheritDoc}
     */
    public function label(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'Diferencias',
            self::Reversed => 'Reversado',
            self::Annulled => 'Anulado',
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
            self::Annulled => 'danger',
            self::WithoutFunds => 'success',
        };
    }
}
