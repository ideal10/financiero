<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesDescuadradosCentroCosto;

/**
 * Why a voucher is on the Comprobantes Descuadrados por Centro de Costo
 * report. The legacy screen listed the three kinds one after the other, in
 * this order.
 */
enum UnbalancedCostCenterIssue: string
{
    /**
     * Its lines of one cost center have debits and credits that, rounded to
     * cents, differ, or that cost center is not two characters long.
     */
    case CostCenter = 'cost_center';

    /** One of its lines has a blank account. */
    case BlankAccount = 'blank_account';

    /** It has no lines at all. */
    case NoLines = 'no_lines';
}
