<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

const NIT_DOCUMENT_TYPE = '31';
const SEARCH_LIMIT = 20;

function terceroToSearchResult(array $row): array
{
    return [
        'identification_number' => $row['cedulanit'],
        'name' => $row['tipodoc'] === NIT_DOCUMENT_TYPE
            ? trim($row['razonsocial'])
            : trim("{$row['nombre1']} {$row['nombre2']} {$row['apellido1']} {$row['apellido2']}"),
    ];
}

$results = [];

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $query = '%' . ($_GET['q'] ?? '') . '%';

    $stmt = $linkbd->prepare(
        "SELECT cedulanit, tipodoc, nombre1, nombre2, apellido1, apellido2, razonsocial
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

    $results = array_map('terceroToSearchResult', $rows);
} catch (\Throwable $e) {
    // financiero database unavailable: report an empty result set, matching AMS's own graceful-degradation contract.
}

echo json_encode($results);
