<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/../Modelos/Tesoreria/Predial/ContabilidadPredialSaldada.php';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Books an AMS forgiveness (prescripción) as comprobante type 18: one line per
 * forgiven fiscal year and concept, from the assessments AMS sends (see
 * ContabilidadPredialSaldada.php). Idempotent on `forgiveness_consecutive`.
 */
const TIPO_COMP_PRESCRIPCION = 18;

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input)) {
    predial_saldada_responder(422, ['error' => 'The request body must be a JSON object.']);
}

predial_saldada_contabilizar($input, 'forgiveness_consecutive', TIPO_COMP_PRESCRIPCION, 'Prescripcion');
