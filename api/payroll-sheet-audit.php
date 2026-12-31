<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use App\Identity\Identity;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Records in Financiero's human resources audit that a user uploaded a payroll
 * sheet in AMS.
 */
const NOMBRE_FUNCION = 'Payroll sheet upload';

AmsEndpoint::post('payroll-sheet-audit', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;

    foreach (['accion', 'payroll_sheet_id', 'username', 'ip'] as $field) {
        if (! array_key_exists($field, $input)) {
            throw new InvalidPayloadException("Falta el campo {$field}.");
        }
    }

    $linkbd = $request->mysqli();
    $accion = ucwords(strtolower($input['accion']));
    $nombreFuncion = NOMBRE_FUNCION;

    $linkbd->begin_transaction();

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

    $usuario = Identity::users()->byUsername((string) $input['username']);

    $result = $linkbd->query('SELECT MAX(id) AS max_id FROM hum_auditoria FOR UPDATE');
    $maxId = ((int) ($result->fetch_assoc()['max_id'] ?? 0)) + 1;

    $fechaHora = new DateTime('now')->format('Y-m-d H:i:s.v');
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
        $input['payroll_sheet_id'],
    );
    $stmt->execute();

    $linkbd->commit();

    return AmsAnswer::done('recorded', 'Auditoría guardada.', ['id' => $maxId, 'replayed' => false]);
});
