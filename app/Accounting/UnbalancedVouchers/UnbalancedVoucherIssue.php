<?php

declare(strict_types=1);

namespace App\Accounting\UnbalancedVouchers;

/**
 * Why a voucher is on the Comprobantes Descuadrados report. The legacy screen
 * listed the three kinds one after the other, in this order.
 */
enum UnbalancedVoucherIssue: string
{
    /** Its debits and credits, rounded to cents, differ. */
    case Unbalanced = 'unbalanced';

    /** One of its lines has a blank account: a warning, with no amounts. */
    case BlankAccount = 'blank_account';

    /** It has no lines at all: a warning, with no amounts. */
    case NoLines = 'no_lines';
}
