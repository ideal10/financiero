<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/../Modelos/Tesoreria/Predial/ContabilidadPredialSaldada.php';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Voids the type 18 voucher booked for a forgiveness AMS annulled. Idempotent:
 * a forgiveness never booked, or already reversed, answers ok untouched.
 */
const TIPO_COMP_PRESCRIPCION = 18;

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset($input['forgiveness_consecutive']) || ! is_numeric($input['forgiveness_consecutive'])) {
    predial_saldada_responder(422, ['error' => 'forgiveness_consecutive is required and must be numeric.']);
}

predial_saldada_reversar(TIPO_COMP_PRESCRIPCION, (int) $input['forgiveness_consecutive']);
