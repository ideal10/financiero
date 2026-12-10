<?php

declare(strict_types=1);

namespace App\Budget;

/**
 * A person who signs a budget document, with the position printed under the
 * signature line and, optionally, the image of their scanned signature
 * printed above it.
 */
final readonly class Signatory
{
    public function __construct(
        public string $name,
        public string $position,
        public ?string $signatureImage = null,
    ) {
    }
}
