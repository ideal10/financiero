<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Database;
use App\Http\JsonResponse;
use App\Storage;
use Modules\Mipg\DocumentosCalidad\DocumentoCalidadRepository;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * The quality documents, for AMS to copy them (DocumentoCalidadRepository):
 * {"entity_code": "50223", "types": [...], "policies": [...], "documents": [...]}.
 * The content of each file is read from quality-document-file.php.
 *
 * An unreachable database is a 500, not an empty answer: AMS must not read
 * it as "there are no documents".
 */
try {
    $documents = new DocumentoCalidadRepository(Database::connection(), Storage::uploads());

    JsonResponse::send(200, [
        'entity_code' => $documents->entityCode(),
        'types' => $documents->types(),
        'policies' => $documents->policies(),
        'documents' => $documents->documents(),
    ]);
} catch (Throwable) {
    JsonResponse::send(500, ['error' => 'The quality documents could not be read.']);
}
