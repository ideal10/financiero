<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\VariacionesTrimestrales;

/**
 * The variations and the totals of the detail accounts.
 */
final readonly class VariacionesResult
{
    /**
     * @param  list<VariacionLine>  $lines
     */
    public function __construct(public array $lines, public float $totalPrevious, public float $totalCurrent)
    {
    }
}
