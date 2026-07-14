<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/_auth.php';

header('Content-Type: application/json;charset=utf8');

require_ams_service_token();

$parameters = [
    'art_predial' => null,
    'art_notificacion' => null,
    'treasurer_name' => null,
];

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $configBasica = $linkbd->query("SELECT art_predial, art_notificacion FROM configbasica WHERE estado = 'S' LIMIT 1")->fetch_assoc();
    $tesoParametros = $linkbd->query("SELECT nombreteso FROM tesoparametros WHERE estado = 'S' LIMIT 1")->fetch_assoc();

    $linkbd->close();

    $parameters['art_predial'] = $configBasica['art_predial'] ?? null;
    $parameters['art_notificacion'] = $configBasica['art_notificacion'] ?? null;
    $parameters['treasurer_name'] = $tesoParametros['nombreteso'] ?? null;
} catch (\Throwable $e) {
    // financiero database unavailable: report nulls, matching AMS's own graceful-degradation contract.
}

echo json_encode($parameters);
