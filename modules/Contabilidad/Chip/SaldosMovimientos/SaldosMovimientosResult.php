<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\SaldosMovimientos;

/**
 * The balance's rows and the totals of its detail accounts.
 */
final readonly class SaldosMovimientosResult
{
    /**
     * @param  list<SaldosMovimientosLine>  $lines
     * @param  array{opening: float, debits: float, credits: float, closing: float}  $totals
     */
    public function __construct(public array $lines, public array $totals)
    {
    }

    /**
     * @param  list<SaldosMovimientosLine>  $lines
     */
    public static function of(array $lines, int $detailDigits): self
    {
        $totals = ['opening' => 0.0, 'debits' => 0.0, 'credits' => 0.0, 'closing' => 0.0];
        foreach ($lines as $line) {
            if (strlen($line->account) === $detailDigits) {
                $totals['opening'] += $line->opening;
                $totals['debits'] += $line->debits;
                $totals['credits'] += $line->credits;
                $totals['closing'] += $line->closing;
            }
        }

        return new self($lines, $totals);
    }
}
