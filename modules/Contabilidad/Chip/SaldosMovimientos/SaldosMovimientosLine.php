<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\SaldosMovimientos;

/**
 * One account of the balance.
 */
final readonly class SaldosMovimientosLine
{
    public function __construct(
        public string $account,
        public string $name,
        public float $opening,
        public float $debits,
        public float $credits,
        public float $closing,
    ) {
    }
}
