<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Whether a cash receipt (recibo de caja) number can back a paz y salvo
 * charged by the municipality: it must exist, be a revenue receipt (tipo 3)
 * and not be annulled, the same check teso-pazysalvo.php applies in v0.1.
 */
function respond(int $status, array $body)
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$receipt = $_GET['receipt'] ?? '';

if (! is_string($receipt) || ! ctype_digit($receipt)) {
    respond(422, ['error' => 'receipt is required and must be numeric.']);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $stmt = $linkbd->prepare("SELECT 1 FROM tesoreciboscaja WHERE id_recibos = ? AND tipo = '3' AND estado = 'S' LIMIT 1");
    $stmt->bind_param('i', $receipt);
    $stmt->execute();

    $valid = $stmt->get_result()->fetch_row() !== null;

    $linkbd->close();

    respond(200, ['valid' => $valid]);
} catch (Throwable $e) {
    respond(500, ['error' => $e->getMessage()]);
}
