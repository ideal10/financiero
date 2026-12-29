<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\Razonabilidad;

/**
 * One account: the screen shows the closing balance and the warning; the
 * Excel, as the legacy one, the opening balance and the CHIP one.
 */
final readonly class RazonabilidadLine
{
    public function __construct(
        public string $account,
        public string $name,
        public float $opening,
        public float $closing,
        public float $chip,
        public bool $isDetail,
        public bool $needsReview,
    ) {
    }
}
