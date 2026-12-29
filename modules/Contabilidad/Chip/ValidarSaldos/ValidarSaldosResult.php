<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\ValidarSaldos;

/**
 * The validation's rows, the total of the detail opening balances and the
 * quarter whose CHIP balances it compared with.
 */
final readonly class ValidarSaldosResult
{
    /**
     * @param  list<ValidarSaldosLine>  $lines
     */
    public function __construct(public array $lines, public float $totalOpening, public int $chipQuarter, public int $chipYear)
    {
    }
}
