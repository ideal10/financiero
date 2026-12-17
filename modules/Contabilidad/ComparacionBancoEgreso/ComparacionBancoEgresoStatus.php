<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionBancoEgreso;

/**
 * The colour a row of the Comparar valor banco - egreso neto report takes,
 * from the legacy screen's legend (Convenciones).
 */
enum ComparacionBancoEgresoStatus: string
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
}
