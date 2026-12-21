<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require_once __DIR__ . '/../Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

use App\Http\JsonResponse;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\IndustriaComercio\ContabilizacionIca;
use Modules\Tesoreria\IndustriaComercio\ContabilizacionIcaRefused;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Books what AMS's industry and commerce tax (ICA) does, now that AMS owns
 * the declarations: a declaration's accrual, a correction's adjustment, a
 * void and a paid slip's receipt (see ContabilizacionIca). Only this `main`
 * line has it.
 *
 * Idempotent on `posting_key`: 200 {"ok", "already_processed", "tipo_comp",
 * "numerotipo"}; a void of a posting never booked or already reversed answers
 * {"ok", "nothing_to_reverse"} or {"ok", "already_reversed"}. 422 {"error"}
 * when it cannot be booked (missing field, concept without accounts, amounts
 * that do not add up, closed period for `user_document`, or for every user
 * when AMS names nobody).
 */
$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input)) {
    JsonResponse::send(422, ['error' => 'The request body must be a JSON object.']);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $con = conectar_v7();
    $con->set_charset('utf8');

    $guard = isset($input[UsuarioAms::FIELD]) && trim((string) $input[UsuarioAms::FIELD]) !== ''
        ? UsuarioAms::guard($con, $input)
        : WriteGuard::forAnyUser(new PeriodoCerrado($con));

    JsonResponse::send(200, (new ContabilizacionIca($con))->post($input, $guard));
} catch (ContabilizacionIcaRefused|InvalidPayloadException|InvalidComprobanteWrite $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
