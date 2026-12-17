<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use App\Http\JsonResponse;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmsUser;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\SettlementVoucherAccounting;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Books an AMS forgiveness (prescripción) as comprobante type 18: one line per
 * forgiven fiscal year and concept, from the assessments AMS sends (see
 * SettlementVoucherAccounting). Idempotent on `forgiveness_consecutive`.
 */
$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input)) {
    JsonResponse::send(422, ['error' => 'The request body must be a JSON object.']);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $con = conectar_v7();
    $con->set_charset('utf8');

    JsonResponse::send(200, SettlementVoucherAccounting::book(
        $con,
        $input,
        'forgiveness_consecutive',
        SettlementVoucherAccounting::FORGIVENESS,
        'Prescripcion',
        AmsUser::guard($con, $input)
    ));
} catch (InvalidPayloadException|InvalidComprobanteWrite $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
