<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Active bank accounts a collection can be deposited into, the same list the
 * retired abono page offered (tesobancosctas joined to its chart account).
 */
$accounts = [];

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $result = $linkbd->query(
        "SELECT b.cuenta, b.ncuentaban, b.tipo, t.razonsocial
         FROM tesobancosctas b
         INNER JOIN terceros t ON b.tercero = t.cedulanit
         INNER JOIN cuentasnicsp c ON b.cuenta = c.cuenta
         WHERE b.estado = 'S'
         ORDER BY t.razonsocial, b.ncuentaban"
    );

    foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
        $accounts[] = [
            'account' => $row['cuenta'],
            'number' => $row['ncuentaban'],
            'bank_name' => $row['razonsocial'],
            'type' => $row['tipo'],
        ];
    }

    $linkbd->close();
} catch (\Throwable $e) {
    // financiero database unavailable: report an empty list, matching AMS's graceful-degradation contract.
}

echo json_encode(['accounts' => $accounts]);
