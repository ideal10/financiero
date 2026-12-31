<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use Modules\Tesoreria\Tercero\InvalidTercero;
use Modules\Tesoreria\Tercero\TerceroBridge;
use Modules\Tesoreria\Tercero\TerceroConflict;

/**
 * Creates or updates the third party (`terceros`) of `identification_number`
 * for AMS's `parties` (see TerceroBridge::save()), and answers it as AMS
 * mirrors it (TerceroRecord), with its new fingerprint:
 * 201 {"created": true, "tercero": {...}} or 200 {"created": false, "tercero": {...}}.
 *
 * data.payload_invalid when it cannot be saved (the screen's rules);
 * data.conflict with `tercero` when it changed since AMS read it
 * (`expected_fingerprint`) or has another document type.
 */
AmsEndpoint::post('terceros-save', static function (AmsRequest $request): AmsAnswer {
    try {
        $saved = (new TerceroBridge(Database::connection()))->save($request->input, (string) ($_SERVER['REMOTE_ADDR'] ?? ''), date('Y-m-d H:i:s'));
    } catch (InvalidTercero $e) {
        throw new AmsFailure(AmsAnswer::PAYLOAD_INVALID, $e->getMessage(), previous: $e);
    } catch (TerceroConflict $e) {
        throw new AmsFailure(AmsAnswer::CONFLICT, $e->getMessage(), ['tercero' => $e->current->toArray()], $e);
    }

    return AmsAnswer::done('recorded', 'Tercero guardado.', ['created' => $saved['created'], 'tercero' => $saved['tercero']->toArray()], $saved['created'] ? 201 : 200);
});
