<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use Modules\Tesoreria\Tercero\TerceroRecord;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

// An empty array (not null) when not found, since AMS's FinancieroApiClient
// decodes the response body as an array.
$tercero = [];

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $stmt = $linkbd->prepare('SELECT ' . implode(', ', TerceroRecord::COLUMNS) . ' FROM terceros WHERE cedulanit = ? LIMIT 1');
    $stmt->bind_param('s', $_GET['cedulanit']);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $linkbd->close();

    if ($row) {
        $tercero = TerceroRecord::fromRow((object) $row)->summary();
    }
} catch (\Throwable) {
    // financiero database unavailable: report an empty result, matching AMS's own graceful-degradation contract.
}

echo json_encode($tercero);
