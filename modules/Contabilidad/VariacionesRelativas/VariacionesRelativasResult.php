<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

/**
 * The rows of the Variaciones relativas report, by account code, and the
 * totals of the detail (auxiliary) accounts, as the legacy screen added
 * them up.
 */
final readonly class VariacionesRelativasResult
{
    public float $previousTotal;

    public float $currentTotal;

    /**
     * @param  list<VariacionesRelativasLine>  $lines
     */
    public function __construct(public array $lines)
    {
        $previous = 0.0;
        $current = 0.0;
        foreach ($lines as $line) {
            if ($line->isDetail) {
                $previous += $line->previousBalance;
                $current += $line->currentBalance;
            }
        }
        $this->previousTotal = $previous;
        $this->currentTotal = $current;
    }

    /**
     * @return array{lines: list<array<string, mixed>>, previous_total: float, current_total: float}
     */
    public function toArray(): array
    {
        return [
            'lines' => array_map(fn (VariacionesRelativasLine $line): array => $line->toArray(), $this->lines),
            'previous_total' => $this->previousTotal,
            'current_total' => $this->currentTotal,
        ];
    }
}
