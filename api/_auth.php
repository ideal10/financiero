<?php

/**
 * Shared bearer-token check for endpoints financiero exposes to AMS. AMS
 * presents its own per-tenant outbound credential (funcion_empalme()'s 6th
 * element), the counterpart of ams_service_token() used in the other
 * direction (financiero -> AMS).
 */
function require_ams_service_token(): void
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    if (strncmp($header, 'Bearer ', 7) !== 0) {
        http_response_code(401);
        echo json_encode(['error' => 'Missing bearer token']);
        exit;
    }

    $provided = substr($header, 7);
    $expected = funcion_empalme()[5] ?? null;

    if (! $expected || ! hash_equals($expected, $provided)) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid token']);
        exit;
    }
}
