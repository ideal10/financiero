<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Database;
use App\Http\JsonResponse;
use Modules\Mipg\Organizacion\OrganizacionRepository;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * The entity's dependencies and the employees with an active position, for
 * AMS's document management: {"dependencies": [...], "employees": [...]}.
 *
 * An unreachable database is a 500, not an empty answer: AMS must not read
 * it as "nobody works here".
 */
try {
    $organization = new OrganizacionRepository(Database::connection());

    JsonResponse::send(200, ['dependencies' => $organization->dependencies(), 'employees' => $organization->employees()]);
} catch (Throwable) {
    JsonResponse::send(500, ['error' => 'The organization could not be read.']);
}
