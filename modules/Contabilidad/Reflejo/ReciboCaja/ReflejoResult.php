<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * What booking a cash receipt again produced: the voucher lines, whether
 * the receipts of the settlement must point at the receipt's number
 * (property tax with years other than the user's), and the detail lines
 * the legacy page appended while booking, which its audit entry listed.
 */
final readonly class ReflejoResult
{
    /**
     * @param  list<ComprobanteLine>  $lines
     * @param  list<ReflectedReceiptLine>  $appendedDetail
     */
    public function __construct(
        public array $lines,
        public bool $pointsReceiptsAtNumber = false,
        public array $appendedDetail = [],
    ) {
    }
}
