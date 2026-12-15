<?php

declare(strict_types=1);

namespace App\Home\Publications;

use InvalidArgumentException;

/** A publication form with wrong fields, each with the message to show. */
final class InvalidPublication extends InvalidArgumentException
{
    /**
     * @param  array<string, string>  $errors  field => message
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}
