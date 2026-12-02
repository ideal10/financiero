<?php

declare(strict_types=1);

namespace App\Budget;

/**
 * A person who signs a budget document, with the position printed under the
 * signature line.
 */
final readonly class Signatory
{
    public function __construct(
        public string $name,
        public string $position,
    ) {
    }
}
