<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

$configuration = ['codigo' => null, 'codini' => null];

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $row = $linkbd->query("SELECT codigo, codini FROM codigosbarras WHERE estado = 'S' AND tipo = '01' LIMIT 1")->fetch_assoc();

    $linkbd->close();

    $configuration['codigo'] = $row['codigo'] ?? null;
    $configuration['codini'] = $row['codini'] ?? null;
} catch (\Throwable $e) {
    // financiero database unavailable: report nulls, matching AMS's own graceful-degradation contract.
}

echo json_encode($configuration);
