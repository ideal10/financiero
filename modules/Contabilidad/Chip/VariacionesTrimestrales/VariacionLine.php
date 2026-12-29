<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\VariacionesTrimestrales;

/**
 * One account's variation. The percentage is null when the previous balance is
 * zero; it still counts as significant when the balance changed.
 */
final readonly class VariacionLine
{
    public function __construct(
        public string $account,
        public string $name,
        public float $previous,
        public float $current,
        public float $variation,
        public ?float $percentage,
        public bool $isSignificant,
        public bool $isDetail,
    ) {
    }
}
