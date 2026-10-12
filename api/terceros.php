<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

const NIT_DOCUMENT_TYPE = '31';

function terceroToArray(array $row): array
{
    return [
        'identification_number' => $row['cedulanit'],
        'document_type' => $row['tipodoc'],
        'name' => $row['tipodoc'] === NIT_DOCUMENT_TYPE
            ? trim($row['razonsocial'])
            : trim("{$row['nombre1']} {$row['nombre2']} {$row['apellido1']} {$row['apellido2']}"),
        'address' => $row['direccion'] ?: null,
        'phone' => $row['telefono'] ?: null,
        'mobile_phone' => $row['celular'] ?: null,
        'email' => $row['email'] ?: null,
        'department_code' => $row['depto'] ?: null,
        'municipality_code' => $row['mnpio'] ?: null,
        'tax_regime' => $row['regimen'] ?: null,
        'is_taxpayer' => $row['contribuyente'] === 'S',
        'is_active' => $row['estado'] === 'S',
    ];
}

// An empty array (not null) when not found, since AMS's FinancieroApiClient
// decodes the response body as an array.
$tercero = [];

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $stmt = $linkbd->prepare(
        'SELECT cedulanit, tipodoc, nombre1, nombre2, apellido1, apellido2, razonsocial,
                direccion, telefono, celular, email, depto, mnpio, regimen, contribuyente, estado
         FROM terceros WHERE cedulanit = ? LIMIT 1'
    );
    $stmt->bind_param('s', $_GET['cedulanit']);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $linkbd->close();

    if ($row) {
        $tercero = terceroToArray($row);
    }
} catch (\Throwable $e) {
    // financiero database unavailable: report an empty result, matching AMS's own graceful-degradation contract.
}

echo json_encode($tercero);
