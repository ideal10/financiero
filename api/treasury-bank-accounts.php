<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;

/**
 * Active bank accounts a collection can be deposited into, the same list the
 * retired abono page offered (tesobancosctas joined to its chart account).
 */
AmsEndpoint::get('treasury-bank-accounts', static function (AmsRequest $request): AmsAnswer {
    $accounts = [];
    $linkbd = $request->mysqli();

    try {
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
    } catch (\Throwable) {
        // The tables are not there: report an empty list, matching AMS's graceful-degradation contract.
    }

    return AmsAnswer::plain(['accounts' => $accounts]);
});
