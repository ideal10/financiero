<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Mipg\Organizacion\OrganizacionRepository;

/**
 * The entity's dependencies and the employees with an active position, for
 * AMS's document management: {"dependencies": [...], "employees": [...]}.
 *
 * A failed read is an error, not an empty answer: AMS must not read it as
 * "nobody works here".
 */
AmsEndpoint::get('organization', static function (AmsRequest $request): AmsAnswer {
    $organization = new OrganizacionRepository(Database::connection());

    return AmsAnswer::plain(['dependencies' => $organization->dependencies(), 'employees' => $organization->employees()]);
});
