<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/../Modelos/Tesoreria/Predial/ContabilidadPredialSaldada.php';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Books an AMS exoneración (comprobante type 32) or exento (type 33), the types
 * the legacy teso-exoneracionpredios.php screen used: one line per fiscal year
 * and concept, from the assessments AMS sends (see ContabilidadPredialSaldada.php).
 * Idempotent on `kind` + `exemption_consecutive`.
 */
const TIPOS_COMP_EXENCION = [
    'exoneration' => [PREDIAL_TIPO_COMP_EXONERACION, 'Exoneracion'],
    'exemption' => [PREDIAL_TIPO_COMP_EXENTO, 'Exento'],
];

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset(TIPOS_COMP_EXENCION[$input['kind'] ?? null])) {
    predial_saldada_responder(422, ['error' => 'kind must be exoneration or exemption.']);
}

[$tipoComp, $etiqueta] = TIPOS_COMP_EXENCION[$input['kind']];

predial_saldada_contabilizar($input, 'exemption_consecutive', $tipoComp, $etiqueta);
