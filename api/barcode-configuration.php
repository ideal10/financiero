<?php

/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * No AMS caller since AMS keeps these values in its own property tax document
 * settings (DocumentSetting, imported once with treasury:import-document-settings).
 * Kept until the retirement cutover, when it is deleted with the other bridge plumbing.
 */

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
