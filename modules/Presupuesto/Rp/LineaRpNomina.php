<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Modules\Presupuesto\Cdp\LineaCdp;

/**
 * Lo que un funcionario gasta de una línea del CDP de su nómina.
 */
final readonly class LineaRpNomina
{
    public function __construct(public LineaCdp $cdpLine, public float $value)
    {
    }

    /**
     * El saldo del CDP que la línea gasta: las líneas del CDP que solo
     * cambian en la meta comparten saldo (ver SaldoCdpQuery).
     */
    public function balanceKey(): string
    {
        return self::key($this->cdpLine->account, $this->cdpLine->source, $this->cdpLine->budgetSection, $this->cdpLine->program, $this->cdpLine->project);
    }

    public static function key(string $account, string $source, string $budgetSection, string $program, string $project): string
    {
        return implode('|', [$account, $source, $budgetSection, $program, $project]);
    }
}
