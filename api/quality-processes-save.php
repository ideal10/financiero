<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use App\Identity\Identity;
use Modules\Mipg\InvalidParametroMipg;
use Modules\Mipg\Procesos\ProcesoConflict;
use Modules\Mipg\Procesos\ProcesoForm;
use Modules\Mipg\Procesos\ProcesoRecorder;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Writes the processes AMS owns (ProcesoRecorder). `user_document` is who
 * does it, for the audit, and the body has one of:
 *
 * - `processes`: hands them all over to AMS. 200 {"handed_over": 20}.
 * - `process`: creates or updates one by its `ams_id`. 201 or 200 {"id": 21, "created": true}.
 *
 * data.payload_invalid when it cannot be saved and data.conflict when the
 * prefix is repeated or the processes are not the ones AMS copied.
 */
AmsEndpoint::post('quality-processes-save', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    $processes = $input['processes'] ?? null;
    $process = $input['process'] ?? null;

    if (is_array($processes) === is_array($process) || ($processes !== null && ! array_all($processes, static fn (mixed $sent): bool => is_array($sent)))) {
        throw new InvalidPayloadException('El cuerpo de la solicitud debe traer `processes` o `process`.');
    }

    $connection = $request->mysqli();
    $userDocument = is_scalar($input['user_document'] ?? null) ? trim((string) $input['user_document']) : '';
    $userId = $userDocument === '' ? 0 : (Identity::users()->byDocument($userDocument)->localId ?? 0);
    $audit = ProcesoRecorder::auditContext($connection, $userId, (string) ($_SERVER['REMOTE_ADDR'] ?? ''), date('Y-m-d H:i:s'));
    $recorder = new ProcesoRecorder($connection);

    try {
        if (is_array($processes)) {
            return AmsAnswer::done('recorded', 'Procesos guardados.', ['handed_over' => $recorder->handOver(array_values($processes), $audit)]);
        }

        $saved = $recorder->save(ProcesoForm::fromInput($process), $audit);

        return AmsAnswer::done('recorded', 'Proceso guardado.', $saved, $saved['created'] ? 201 : 200);
    } catch (InvalidParametroMipg $e) {
        throw new AmsFailure(AmsAnswer::PAYLOAD_INVALID, $e->getMessage(), previous: $e);
    } catch (ProcesoConflict $e) {
        throw new AmsFailure(AmsAnswer::CONFLICT, $e->getMessage(), previous: $e);
    }
});
