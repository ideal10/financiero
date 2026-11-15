<?php

namespace App\Http;

/**
 * Ends a JSON endpoint (api/*.php) with a status code and a body.
 */
final class JsonResponse
{
    /**
     * Sends the response and stops the script.
     *
     * @param array<string, mixed> $body
     */
    public static function send(int $status, array $body): void
    {
        http_response_code($status);
        echo json_encode($body);
        exit;
    }
}
