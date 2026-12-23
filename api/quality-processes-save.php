<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Database;
use App\Http\JsonResponse;
use App\Identity\Identity;
use Modules\Mipg\InvalidParametroMipg;
use Modules\Mipg\Procesos\ProcesoConflict;
use Modules\Mipg\Procesos\ProcesoForm;
use Modules\Mipg\Procesos\ProcesoRecorder;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Writes the processes AMS owns (ProcesoRecorder). `user_document` is who
 * does it, for the audit, and the body has one of:
 *
 * - `processes`: hands them all over to AMS. 200 {"handed_over": 20}.
 * - `process`: creates or updates one by its `ams_id`. 201 or 200 {"id": 21, "created": true}.
 *
 * 422 {"error"} when it cannot be saved and 409 {"error"} when the prefix is
 * repeated or the processes are not the ones AMS copied, both in Spanish.
 */
$input = json_decode((string) file_get_contents('php://input'), true);
$processes = is_array($input) ? ($input['processes'] ?? null) : null;
$process = is_array($input) ? ($input['process'] ?? null) : null;

if (is_array($processes) === is_array($process) || ($processes !== null && ! array_all($processes, static fn (mixed $sent): bool => is_array($sent)))) {
    JsonResponse::send(422, ['error' => 'The request body must have `processes` or `process`.']);
}

try {
    $connection = Database::mysqli();
    $userDocument = is_scalar($input['user_document'] ?? null) ? trim((string) $input['user_document']) : '';
    $userId = $userDocument === '' ? 0 : (Identity::users()->byDocument($userDocument)->localId ?? 0);
    $audit = ProcesoRecorder::auditContext($connection, $userId, (string) ($_SERVER['REMOTE_ADDR'] ?? ''), date('Y-m-d H:i:s'));
    $recorder = new ProcesoRecorder($connection);

    if (is_array($processes)) {
        JsonResponse::send(200, ['handed_over' => $recorder->handOver(array_values($processes), $audit)]);
    }

    $saved = $recorder->save(ProcesoForm::fromInput($process), $audit);
    JsonResponse::send($saved['created'] ? 201 : 200, $saved);
} catch (InvalidParametroMipg $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
} catch (ProcesoConflict $e) {
    JsonResponse::send(409, ['error' => $e->getMessage()]);
} catch (Throwable) {
    JsonResponse::send(500, ['error' => 'The processes could not be saved.']);
}
