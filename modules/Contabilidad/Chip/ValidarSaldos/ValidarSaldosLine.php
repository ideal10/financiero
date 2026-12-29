<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\ValidarSaldos;

/**
 * One account: its opening balance, the CHIP balance with the sign the legacy
 * screen gave it and the difference.
 */
final readonly class ValidarSaldosLine
{
    public function __construct(
        public string $account,
        public string $name,
        public float $opening,
        public float $chip,
        public float $difference,
        public bool $isDetail,
        public bool $differs,
    ) {
    }
}
