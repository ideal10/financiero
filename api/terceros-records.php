<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Database;
use App\Http\JsonResponse;
use Modules\Tesoreria\Tercero\TerceroBridge;
use Modules\Tesoreria\Tercero\TerceroRecord;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * The third parties of `identification_numbers[]` (up to
 * TerceroBridge::MAX_PAGE) as AMS mirrors them (TerceroRecord), with their
 * fingerprints: {"items": [...]}. Documents not found are left out.
 *
 * Unlike api/terceros.php, an unreachable database is a 500, not an empty
 * answer: AMS must not read it as "no such third party".
 */
$documents = $_GET['identification_numbers'] ?? [];

if (! is_array($documents)) {
    JsonResponse::send(422, ['error' => 'identification_numbers must be a list.']);
}

try {
    $records = (new TerceroBridge(Database::connection()))->records(array_map(static fn (mixed $document): string => is_scalar($document) ? (string) $document : '', array_values($documents)));

    JsonResponse::send(200, ['items' => array_map(static fn (TerceroRecord $record): array => $record->toArray(), $records)]);
} catch (Throwable $e) {
    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
