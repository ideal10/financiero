<?php

declare(strict_types=1);

namespace App\Http\Routing;

use Symfony\Component\HttpFoundation\Response;

/**
 * The response of a legacy action, which already wrote its headers and body
 * with header() and echo. Sending it does nothing, so the status code and the
 * Content-Type the action set are not overwritten and the request ends as it
 * did under the legacy router.
 */
final class LegacyOutputResponse extends Response
{
    public function send(bool $flush = true): static
    {
        return $this;
    }
}
