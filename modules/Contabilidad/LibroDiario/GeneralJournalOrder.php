<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

/**
 * How the Libro diario lists its lines, by the codes of the ORDENA_LIBROS
 * domain (`dominios`) the screen offers.
 */
enum GeneralJournalOrder: int
{
    /** By date, voucher type and number, with a band per date. */
    case ByDate = 1;

    /** By voucher type and number, with a band per voucher type. */
    case ByVoucher = 2;

    /** By account, with a band per account. */
    case ByAccount = 3;
}
