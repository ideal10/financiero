<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Whether a cash receipt (recibo de caja) number can back a paz y salvo
 * charged by the municipality: it must exist, be a revenue receipt (tipo 3)
 * and not be annulled, the same check teso-pazysalvo.php applies in v0.1.
 */
AmsEndpoint::get('cash-receipt', static function (AmsRequest $request): AmsAnswer {
    $receipt = $request->input['receipt'] ?? '';

    if (! is_string($receipt) || ! ctype_digit($receipt)) {
        throw new InvalidPayloadException('receipt es obligatorio y debe ser numérico.');
    }

    $stmt = $request->mysqli()->prepare("SELECT 1 FROM tesoreciboscaja WHERE id_recibos = ? AND tipo = '3' AND estado = 'S' LIMIT 1");
    $stmt->bind_param('i', $receipt);
    $stmt->execute();

    return AmsAnswer::plain(['valid' => $stmt->get_result()->fetch_row() !== null]);
});
