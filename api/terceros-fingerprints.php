<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Database;
use App\Http\JsonResponse;
use Modules\Tesoreria\Tercero\TerceroBridge;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Every third party's fingerprint (TerceroRecord), one page at a time in
 * document order, for AMS's scheduled comparison of its `parties`:
 * {"items": [{"identification_number", "fingerprint"}], "next_after": "..."|null}.
 * `after` is the previous page's `next_after`; `limit` defaults to 500, at most
 * TerceroBridge::MAX_PAGE.
 */
$after = $_GET['after'] ?? null;
$limit = $_GET['limit'] ?? '500';

if (($after !== null && ! is_string($after)) || ! is_string($limit) || preg_match('/^\d+$/', $limit) !== 1) {
    JsonResponse::send(422, ['error' => 'after must be a document and limit a positive integer.']);
}

try {
    JsonResponse::send(200, (new TerceroBridge(Database::connection()))->fingerprints($after, (int) $limit));
} catch (Throwable $e) {
    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
