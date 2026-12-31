<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Mipg\Procesos\ProcesoRepository;

/**
 * The entity's processes, for AMS to take them over (ProcesoRepository):
 * {"processes": [...], "orphan_documents": [...]}.
 *
 * A failed read is an error, not an empty answer: AMS must not read it as
 * "there are no processes".
 */
AmsEndpoint::get('quality-processes', static function (AmsRequest $request): AmsAnswer {
    $processes = new ProcesoRepository($request->mysqli());

    return AmsAnswer::plain(['processes' => $processes->all(), 'orphan_documents' => $processes->orphanDocuments()]);
});
