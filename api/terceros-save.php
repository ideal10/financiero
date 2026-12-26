<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Database;
use App\Http\JsonResponse;
use Modules\Tesoreria\Tercero\InvalidTercero;
use Modules\Tesoreria\Tercero\TerceroBridge;
use Modules\Tesoreria\Tercero\TerceroConflict;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Creates or updates the third party (`terceros`) of `identification_number`
 * for AMS's `parties` (see TerceroBridge::save()), and answers it as AMS
 * mirrors it (TerceroRecord), with its new fingerprint:
 * 201 {"created": true, "tercero": {...}} or 200 {"created": false, "tercero": {...}}.
 *
 * 422 {"error"} when it cannot be saved (the screen's rules, in Spanish);
 * 409 {"error", "tercero"} when it changed since AMS read it
 * (`expected_fingerprint`) or has another document type.
 */
$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input)) {
    JsonResponse::send(422, ['error' => 'The request body must be a JSON object.']);
}

try {
    $saved = (new TerceroBridge(Database::connection()))->save($input, (string) ($_SERVER['REMOTE_ADDR'] ?? ''), date('Y-m-d H:i:s'));

    JsonResponse::send($saved['created'] ? 201 : 200, ['created' => $saved['created'], 'tercero' => $saved['tercero']->toArray()]);
} catch (InvalidTercero $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
} catch (TerceroConflict $e) {
    JsonResponse::send(409, ['error' => $e->getMessage(), 'tercero' => $e->current->toArray()]);
} catch (Throwable $e) {
    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
