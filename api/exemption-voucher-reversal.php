<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/../Modelos/Tesoreria/Predial/ContabilidadPredialSaldada.php';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Voids the type 32/33 voucher booked for an exoneración or exento AMS
 * annulled. Idempotent: one never booked, or already reversed, answers ok
 * untouched.
 */
const TIPOS_COMP_EXENCION = ['exoneration' => PREDIAL_TIPO_COMP_EXONERACION, 'exemption' => PREDIAL_TIPO_COMP_EXENTO];

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset(TIPOS_COMP_EXENCION[$input['kind'] ?? null])) {
    predial_saldada_responder(422, ['error' => 'kind must be exoneration or exemption.']);
}

if (! isset($input['exemption_consecutive']) || ! is_numeric($input['exemption_consecutive'])) {
    predial_saldada_responder(422, ['error' => 'exemption_consecutive is required and must be numeric.']);
}

predial_saldada_reversar(TIPOS_COMP_EXENCION[$input['kind']], (int) $input['exemption_consecutive']);
