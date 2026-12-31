<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use App\Identity\Identity;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\RegistroContable;

/**
 * Records in Financiero's human resources audit that a user uploaded or voided
 * a payroll sheet in AMS, once each (see RegistroContable), at the time it
 * happened (`occurred_at`, now when AMS sends none).
 */
const NOMBRE_FUNCION = 'Payroll sheet upload';

AmsEndpoint::post('payroll-sheet-audit', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;

    foreach (['accion', 'payroll_sheet_id', 'username', 'ip'] as $field) {
        if (! array_key_exists($field, $input)) {
            throw new InvalidPayloadException("Falta el campo {$field}.");
        }
    }
    if (! is_scalar($input['accion']) || ! is_scalar($input['payroll_sheet_id'])) {
        throw new InvalidPayloadException('accion y payroll_sheet_id deben ser texto.');
    }

    $occurredAt = $input['occurred_at'] ?? 'now';
    $moment = is_string($occurredAt) ? date_create_immutable($occurredAt) : false;
    if ($moment === false) {
        throw new InvalidPayloadException('occurred_at debe ser una fecha y hora.');
    }

    $linkbd = $request->mysqli();
    $accion = ucwords(strtolower((string) $input['accion']));
    $sheetId = (string) $input['payroll_sheet_id'];
    $fechaHora = $moment->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s.v');

    return (new RegistroContable($linkbd, $request))->record(DocumentoContable::payrollSheet($sheetId, $accion === 'Void'), 'Auditoría guardada.', static function () use ($linkbd, $input, $accion, $sheetId, $fechaHora): array {
        $nombreFuncion = NOMBRE_FUNCION;
        $stmt = $linkbd->prepare('SELECT id FROM hum_funciones WHERE nombre = ? LIMIT 1');
        $stmt->bind_param('s', $nombreFuncion);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row) {
            $intFuncion = (int) $row['id'];
        } else {
            $result = $linkbd->query('SELECT MAX(id) AS max_id FROM hum_funciones FOR UPDATE');
            $intFuncion = ((int) ($result->fetch_assoc()['max_id'] ?? 0)) + 1;

            $stmt = $linkbd->prepare('INSERT INTO hum_funciones (id, nombre) VALUES (?, ?)');
            $stmt->bind_param('is', $intFuncion, $nombreFuncion);
            $stmt->execute();
        }

        // An earlier release may have written it before there was a registry.
        $stmt = $linkbd->prepare('SELECT MIN(id) AS id FROM hum_auditoria WHERE hum_funciones_id = ? AND accion = ? AND consecutivo = ?');
        $stmt->bind_param('iss', $intFuncion, $accion, $sheetId);
        $stmt->execute();
        $written = $stmt->get_result()->fetch_assoc()['id'] ?? null;
        if ($written !== null) {
            return ['reference' => ['id' => (int) $written], 'isNew' => false];
        }

        $usuario = Identity::users()->byUsername((string) $input['username']);

        $result = $linkbd->query('SELECT MAX(id) AS max_id FROM hum_auditoria FOR UPDATE');
        $maxId = ((int) ($result->fetch_assoc()['max_id'] ?? 0)) + 1;

        $cedula = $usuario?->document;
        $usuarioNombre = $usuario?->username;

        $stmt = $linkbd->prepare(
            'INSERT INTO hum_auditoria (id, hum_funciones_id, accion, cedula, usuario, ip, fecha_hora, consecutivo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'iissssss',
            $maxId,
            $intFuncion,
            $accion,
            $cedula,
            $usuarioNombre,
            $input['ip'],
            $fechaHora,
            $sheetId,
        );
        $stmt->execute();

        return ['reference' => ['id' => $maxId], 'isNew' => true];
    });
});
