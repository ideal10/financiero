<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/_auth.php';

header('Content-Type: application/json;charset=utf8');

require_ams_service_token();

$input = json_decode(file_get_contents('php://input'), true) ?? [];

foreach (['username', 'password'] as $field) {
    if (! array_key_exists($field, $input)) {
        http_response_code(422);
        echo json_encode(['error' => "Missing field: {$field}"]);
        exit;
    }
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$estadoActivo = '1';
$stmt = $linkbd->prepare('SELECT us.id_usu AS id, us.usu_usu AS username, us.nom_usu AS name, us.pass_usu AS password
    FROM usuarios us
    INNER JOIN roles ro ON us.id_rol = ro.id_rol
    WHERE us.usu_usu = ? AND us.est_usu = ? LIMIT 1');
$stmt->bind_param('ss', $input['username'], $estadoActivo);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$verified = false;

if ($user) {
    $storedIsSha256 = strlen($user['password']) === 64;
    $providedSha256 = hash('sha256', $input['password']);

    if ($storedIsSha256) {
        $verified = hash_equals($user['password'], $providedSha256);
    } else {
        // Legacy plaintext row: verify against the raw stored value and upgrade
        // in place, mirroring LoginModel::loginUser()'s SHA256 upgrade.
        $verified = hash_equals($user['password'], $input['password']);

        if ($verified) {
            $update = $linkbd->prepare('UPDATE usuarios SET pass_usu = ? WHERE id_usu = ?');
            $update->bind_param('si', $providedSha256, $user['id']);
            $update->execute();
        }
    }
}

$linkbd->close();

if (! $verified) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid credentials']);
    exit;
}

echo json_encode([
    'username' => $user['username'],
    'name' => $user['name'],
]);
