<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use Modules\Tesoreria\Tercero\TerceroRecord;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

const SEARCH_LIMIT = 20;

$results = [];

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $query = '%' . ($_GET['q'] ?? '') . '%';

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

    $linkbd->close();

    $results = array_map(static fn (array $row): array => TerceroRecord::fromRow((object) $row)->summary(), $rows);
} catch (\Throwable) {
    // financiero database unavailable: report an empty result set, matching AMS's own graceful-degradation contract.
}

echo json_encode($results);
