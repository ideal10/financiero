<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Read-only: the property tax payment agreement installments a taxpayer can
 * still pay, for AMS's eCollect ERP Agent lookup (service code 04, the code
 * printed in teso-acuerdoCuotaPredialPdf.php's barcode). Filter by `tercero`
 * (taxpayer document), `idacuerdo` (agreement number) or both.
 *
 * Follows the abono screen's rule (teso-abonosPredialCrear.php): an agreement
 * is open while estado = 'S' and its active abonos (tesoabono tipomovimiento
 * 201, estado S) are below its valor_pago. Its pending installments
 * (tesoacuerdopredial_pagos estado S, by cuota) are covered in order by those
 * abonos; the first one the abonos do not fully cover is the one due, for
 * what is left of it.
 *
 * An agreement whose installments (in any estado) do not add up to its
 * valor_pago is left out: legacy agreements exist whose installments bill far
 * more or less than the agreement, and those must be settled at the cash desk.
 */
function respond(int $status, array $body)
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$tercero = trim((string) ($_GET['tercero'] ?? ''));
$idAcuerdo = trim((string) ($_GET['idacuerdo'] ?? ''));

if ($tercero === '' && $idAcuerdo === '') {
    respond(422, ['error' => 'Provide tercero, idacuerdo or both.']);
}

if ($idAcuerdo !== '' && ! ctype_digit($idAcuerdo)) {
    respond(422, ['error' => 'idacuerdo must be a positive integer']);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $sql = "SELECT idacuerdo, codcatastral, tercero, cuotas, valor_pago FROM tesoacuerdopredial WHERE estado = 'S'";
    $types = '';
    $params = [];

    if ($tercero !== '') {
        $sql .= ' AND tercero = ?';
        $types .= 's';
        $params[] = $tercero;
    }

    if ($idAcuerdo !== '') {
        $sql .= ' AND idacuerdo = ?';
        $types .= 'i';
        $params[] = (int) $idAcuerdo;
    }

    $sql .= ' ORDER BY idacuerdo LIMIT 50';

    $stmt = $linkbd->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $agreements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $abonosStmt = $linkbd->prepare(
        "SELECT COALESCE(SUM(valortotal), 0) AS total FROM tesoabono WHERE idacuerdo = ? AND tipomovimiento = '201' AND estado = 'S'"
    );
    $installmentsStmt = $linkbd->prepare(
        "SELECT cuota, valor_pago, fecha_pago, estado FROM tesoacuerdopredial_pagos WHERE idacuerdo = ? ORDER BY cuota"
    );

    $installments = [];

    foreach ($agreements as $agreement) {
        $id = (int) $agreement['idacuerdo'];

        $abonosStmt->bind_param('i', $id);
        $abonosStmt->execute();
        $paid = round((float) $abonosStmt->get_result()->fetch_assoc()['total'], 2);

        if ($paid >= round((float) $agreement['valor_pago'], 2)) {
            continue;
        }

        $installmentsStmt->bind_param('i', $id);
        $installmentsStmt->execute();
        $rows = $installmentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

        if (abs(array_sum(array_column($rows, 'valor_pago')) - (float) $agreement['valor_pago']) > 1) {
            continue;
        }

        $covered = 0.0;

        foreach ($rows as $row) {
            if ($row['estado'] !== 'S') {
                continue;
            }

            $covered = round($covered + (float) $row['valor_pago'], 2);

            if ($covered <= $paid) {
                continue;
            }

            $installments[] = [
                'idacuerdo' => $id,
                'tercero' => (string) $agreement['tercero'],
                'codcatastral' => (string) $agreement['codcatastral'],
                'installment' => (int) $row['cuota'],
                'installments' => (int) $agreement['cuotas'],
                'amount' => round($covered - $paid, 2),
                'due_date' => (string) $row['fecha_pago'],
                'agreement_total' => round((float) $agreement['valor_pago'], 2),
                'paid_to_date' => $paid,
            ];

            break;
        }
    }

    $linkbd->close();

    respond(200, ['installments' => $installments]);
} catch (Throwable $e) {
    respond(500, ['error' => $e->getMessage()]);
}
