<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

/**
 * What the screen registers of one CDP line: the value, and, when the CDP
 * line has no CPC but its account takes one, how that value is split among
 * CPC codes.
 */
final readonly class RpBasicoLine
{
    /**
     * @param  array<string, float>  $cpcs  value by CPC code
     */
    public function __construct(
        public int $cdpLineId,
        public float $value,
        public array $cpcs = [],
    ) {
    }
}
