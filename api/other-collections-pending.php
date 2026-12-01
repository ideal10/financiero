<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Read-only: the otros recaudos (tesorecaudos) a taxpayer can still pay, for
 * AMS's eCollect ERP Agent lookup (service code 03, the code printed in
 * Vistas/Tesoreria/Ingresos/OtrosRecaudos/otros-recaudos-pdf.php's barcode,
 * whose consecutive is id_recaudo). Filter by `tercero` (taxpayer document),
 * `id_recaudo` (collection number) or both.
 *
 * A collection is pending while estado = 'S'; paying it at the cash desk
 * (teso-recibocaja.php) sets it to 'P'. Nothing is written here: AMS only
 * records the electronic payment and staff book the cash receipt in
 * Financiero.
 */
function respond(int $status, array $body)
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$tercero = trim((string) ($_GET['tercero'] ?? ''));
$idRecaudo = trim((string) ($_GET['id_recaudo'] ?? ''));

if ($tercero === '' && $idRecaudo === '') {
    respond(422, ['error' => 'Provide tercero, id_recaudo or both.']);
}

if ($idRecaudo !== '' && ! ctype_digit($idRecaudo)) {
    respond(422, ['error' => 'id_recaudo must be a positive integer']);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $sql = "SELECT id_recaudo, fecha, vigencia, tercero, valortotal, concepto FROM tesorecaudos WHERE estado = 'S'";
    $types = '';
    $params = [];

    if ($tercero !== '') {
        $sql .= ' AND tercero = ?';
        $types .= 's';
        $params[] = $tercero;
    }

    if ($idRecaudo !== '') {
        $sql .= ' AND id_recaudo = ?';
        $types .= 'i';
        $params[] = (int) $idRecaudo;
    }

    $sql .= ' ORDER BY id_recaudo LIMIT 50';

    $stmt = $linkbd->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $linkbd->close();

    $collections = array_map(fn (array $row) => [
        'id_recaudo' => (int) $row['id_recaudo'],
        'tercero' => (string) $row['tercero'],
        'date' => (string) $row['fecha'],
        'year' => (int) $row['vigencia'],
        'concept' => (string) $row['concepto'],
        'total' => round((float) $row['valortotal'], 2),
    ], $rows);

    respond(200, ['collections' => $collections]);
} catch (Throwable $e) {
    respond(500, ['error' => $e->getMessage()]);
}
