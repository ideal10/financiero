<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/_auth.php';

header('Content-Type: application/json;charset=utf8');

require_ams_service_token();

$input = json_decode(file_get_contents('php://input'), true) ?? [];

foreach (['accion', 'payroll_sheet_id', 'username', 'ip'] as $field) {
    if (! array_key_exists($field, $input)) {
        http_response_code(422);
        echo json_encode(['error' => "Missing field: {$field}"]);
        exit;
    }
}

const NOMBRE_FUNCION = 'Payroll sheet upload';

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$accion = ucwords(strtolower($input['accion']));
$nombreFuncion = NOMBRE_FUNCION;

$stmt = $linkbd->prepare('SELECT id FROM hum_funciones WHERE nombre = ? LIMIT 1');
$stmt->bind_param('s', $nombreFuncion);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if ($row) {
    $intFuncion = (int) $row['id'];
} else {
    $result = $linkbd->query('SELECT MAX(id) AS max_id FROM hum_funciones');
    $intFuncion = ((int) ($result->fetch_assoc()['max_id'] ?? 0)) + 1;

    $stmt = $linkbd->prepare('INSERT INTO hum_funciones (id, nombre) VALUES (?, ?)');
    $stmt->bind_param('is', $intFuncion, $nombreFuncion);
    $stmt->execute();
}

$stmt = $linkbd->prepare('SELECT cc_usu, usu_usu FROM usuarios WHERE usu_usu = ? LIMIT 1');
$stmt->bind_param('s', $input['username']);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

$result = $linkbd->query('SELECT MAX(id) AS max_id FROM hum_auditoria');
$maxId = ((int) ($result->fetch_assoc()['max_id'] ?? 0)) + 1;

$fechaHora = (new DateTime('now'))->format('Y-m-d H:i:s.v');
$cedula = $usuario['cc_usu'] ?? null;
$usuarioNombre = $usuario['usu_usu'] ?? null;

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

$linkbd->close();

echo json_encode(['ok' => true, 'id' => $maxId]);
