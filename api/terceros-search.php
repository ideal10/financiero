<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * The first active third parties whose names or document contain `q`.
 */
const SEARCH_LIMIT = 20;

AmsEndpoint::get('terceros-search', static function (AmsRequest $request): AmsAnswer {
    $results = [];
    $query = '%' . ($request->input['q'] ?? '') . '%';
    $linkbd = $request->mysqli();

    try {
        $stmt = $linkbd->prepare(
            'SELECT ' . implode(', ', TerceroRecord::COLUMNS) . "
             FROM terceros
             WHERE estado = 'S'
               AND CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) LIKE ?
             ORDER BY apellido1, apellido2, nombre1, nombre2
             LIMIT " . SEARCH_LIMIT
        );
        $stmt->bind_param('s', $query);
        $stmt->execute();

        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $results = array_map(static fn (array $row): array => TerceroRecord::fromRow((object) $row)->summary(), $rows);
    } catch (\Throwable) {
        // The third parties cannot be read: report an empty result set, matching AMS's own graceful-degradation contract.
    }

    return AmsAnswer::plain($results);
});
