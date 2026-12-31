<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * The third party of `cedulanit` as AMS shows it.
 */
AmsEndpoint::get('terceros', static function (AmsRequest $request): AmsAnswer {
    // An empty array (not null) when not found, since AMS's FinancieroApiClient
    // decodes the response body as an array.
    $tercero = [];
    $cedulanit = $request->input['cedulanit'] ?? null;
    $linkbd = $request->mysqli();

    try {
        $stmt = $linkbd->prepare('SELECT ' . implode(', ', TerceroRecord::COLUMNS) . ' FROM terceros WHERE cedulanit = ? LIMIT 1');
        $stmt->bind_param('s', $cedulanit);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();

        if ($row) {
            $tercero = TerceroRecord::fromRow((object) $row)->summary();
        }
    } catch (\Throwable) {
        // The third parties cannot be read: report an empty result, matching AMS's own graceful-degradation contract.
    }

    return AmsAnswer::plain($tercero);
});
