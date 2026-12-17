<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use App\Http\JsonResponse;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Books an AMS exoneration (comprobante type 32) or exemption (type 33), the types
 * the legacy teso-exoneracionpredios.php screen used: one line per fiscal year
 * and concept, from the assessments AMS sends (see ContabilizacionLiquidacion).
 * Idempotent on `kind` + `exemption_consecutive`.
 */
// The labels start each voucher line description, accounting data kept in Spanish.
$voucherTypes = [
    'exoneration' => [ContabilizacionLiquidacion::EXONERATION, 'Exoneracion'],
    'exemption' => [ContabilizacionLiquidacion::EXEMPTION, 'Exento'],
];

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset($voucherTypes[$input['kind'] ?? null])) {
    JsonResponse::send(422, ['error' => 'kind must be exoneration or exemption.']);
}

[$voucherType, $label] = $voucherTypes[$input['kind']];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $con = conectar_v7();
    $con->set_charset('utf8');

    JsonResponse::send(200, ContabilizacionLiquidacion::book($con, $input, 'exemption_consecutive', $voucherType, $label, UsuarioAms::guard($con, $input)));
} catch (InvalidPayloadException|InvalidComprobanteWrite $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
