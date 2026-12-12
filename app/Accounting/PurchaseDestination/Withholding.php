<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

/**
 * A withholding applied to a filed purchase destination
 * (`ccpetdc_retenciones`): which one (`tesoretenciones`), its percentage and
 * its value, both rounded to two decimals.
 */
final readonly class Withholding
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public float $percentage,
        public float $value,
    ) {
    }
}
