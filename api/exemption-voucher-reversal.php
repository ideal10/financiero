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
 * Voids the type 32/33 voucher booked for an exoneration or exemption AMS
 * annulled. Idempotent: one never booked, or already reversed, answers ok
 * untouched.
 */
$voucherTypes = [
    'exoneration' => ContabilizacionLiquidacion::EXONERATION,
    'exemption' => ContabilizacionLiquidacion::EXEMPTION,
];

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset($voucherTypes[$input['kind'] ?? null])) {
    JsonResponse::send(422, ['error' => 'kind must be exoneration or exemption.']);
}

if (! isset($input['exemption_consecutive']) || ! is_numeric($input['exemption_consecutive'])) {
    JsonResponse::send(422, ['error' => 'exemption_consecutive is required and must be numeric.']);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $con = conectar_v7();
    $con->set_charset('utf8');

    JsonResponse::send(200, ContabilizacionLiquidacion::reverse($con, $voucherTypes[$input['kind']], (int) $input['exemption_consecutive'], UsuarioAms::guard($con, $input)));
} catch (InvalidPayloadException|InvalidComprobanteWrite $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
