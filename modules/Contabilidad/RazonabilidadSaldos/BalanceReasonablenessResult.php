<?php

declare(strict_types=1);

namespace Modules\Contabilidad\RazonabilidadSaldos;

/**
 * The Razonabilidad Saldos Finales report: its accounts in code order.
 */
final readonly class BalanceReasonablenessResult
{
    /**
     * @param  list<BalanceReasonablenessLine>  $lines
     */
    public function __construct(public array $lines)
    {
    }

    /**
     * @return array{lines: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return ['lines' => array_map(fn (BalanceReasonablenessLine $line): array => $line->toArray(), $this->lines)];
    }
}
