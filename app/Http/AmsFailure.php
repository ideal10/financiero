<?php

declare(strict_types=1);

namespace App\Http;

use Exception;
use Throwable;

/**
 * An endpoint ends with one of AmsAnswer's codes. AmsEndpoint rolls back and
 * answers it.
 */
final class AmsFailure extends Exception
{
    /**
     * @param  array<string, mixed>  $data  more keys of the answer
     */
    public function __construct(
        public readonly string $amsCode,
        public readonly ?string $amsMessage = null,
        public readonly array $data = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($amsMessage ?? $amsCode, previous: $previous);
    }

    /** For a message that cannot say what it would do without doing it. */
    public static function noDryRun(): self
    {
        return new self(AmsAnswer::PAYLOAD_INVALID, 'Este mensaje no admite simulación.');
    }
}
