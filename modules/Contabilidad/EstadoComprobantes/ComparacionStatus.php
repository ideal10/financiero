<?php

declare(strict_types=1);

namespace Modules\Contabilidad\EstadoComprobantes;

use BackedEnum;

/**
 * How a document of the Estado comprobantes comparisons ended against its
 * voucher, which colors its row.
 */
interface ComparacionStatus extends BackedEnum
{
    /**
     * What the legend says, blank for the rows that match.
     */
    public function label(): string;

    /**
     * A tone of the stylebook (success, warning, danger, info), blank for the
     * rows that match.
     */
    public function tone(): string;
}
