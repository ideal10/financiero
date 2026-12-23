<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Database;
use App\Http\JsonResponse;
use Modules\Mipg\Procesos\ProcesoRepository;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * The entity's processes, for AMS to take them over (ProcesoRepository):
 * {"processes": [...], "orphan_documents": [...]}.
 *
 * An unreachable database is a 500, not an empty answer: AMS must not read
 * it as "there are no processes".
 */
try {
    $processes = new ProcesoRepository(Database::mysqli());

    JsonResponse::send(200, ['processes' => $processes->all(), 'orphan_documents' => $processes->orphanDocuments()]);
} catch (Throwable) {
    JsonResponse::send(500, ['error' => 'The processes could not be read.']);
}
