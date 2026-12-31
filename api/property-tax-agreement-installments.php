<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Read-only: the property tax payment agreement installments a taxpayer can
 * still pay, for AMS's eCollect ERP Agent lookup (service code 04, the code
 * printed in teso-acuerdoCuotaPredialPdf.php's barcode). Filter by `tercero`
 * (taxpayer document), `idacuerdo` (agreement number) or both. eCollect
 * usually sends a lone `idacuerdo` and pays a single installment, so each
 * agreement yields only its oldest unpaid installment, never the whole plan.
 *
 * Follows the abono screen's rule (teso-abonosPredialCrear.php): an agreement
 * is open while estado = 'S' and its active abonos (tesoabono tipomovimiento
 * 201, estado S) are below its valor_pago. Its pending installments
 * (tesoacuerdopredial_pagos estado S, by cuota) are covered in order by those
 * abonos; the first one the abonos do not fully cover is the one due, for
 * what is left of it.
 *
 * Installment amounts are not checked against the agreement's valor_pago:
 * legacy agreements whose installments do not add up to it are still served.
 */
AmsEndpoint::get('property-tax-agreement-installments', static function (AmsRequest $request): AmsAnswer {
    $tercero = trim((string) ($request->input['tercero'] ?? ''));
    $idAcuerdo = trim((string) ($request->input['idacuerdo'] ?? ''));

    if ($tercero === '' && $idAcuerdo === '') {
        throw new InvalidPayloadException('Envíe tercero, idacuerdo o ambos.');
    }

    if ($idAcuerdo !== '' && ! ctype_digit($idAcuerdo)) {
        throw new InvalidPayloadException('idacuerdo debe ser un entero positivo.');
    }

    $linkbd = $request->mysqli();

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

    return AmsAnswer::plain(['installments' => $installments]);
});
