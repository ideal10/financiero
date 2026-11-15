<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * TRANSITIONAL MIRROR. Writes an AMS property-tax invoice into the legacy
 * `tesoliquidapredial` / `_det` / `_desc` tables, keyed by the invoice's
 * `consecutive` (financiero's `idpredial` is defined to always match it).
 *
 * It exists only because teso-recibocaja.php, the recibo-de-caja reflejar
 * pages and ReconocimientoLiquidacionModel still read those tables. AMS is the
 * system of record for invoices; delete this endpoint (and the AMS service
 * FinancieroPropertyTaxLiquidation) once those readers fetch the invoice from
 * AMS instead. See docs/gaps.md, "Retire the tesoliquidapredial mirror".
 *
 * Idempotent: AMS retries, so a replay of a still-open ('S') liquidation
 * rewrites its rows, and one that is already paid or annulled is left alone.
 */
function respond(int $status, array $body)
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input)) {
    respond(422, ['error' => 'The request body must be a JSON object.']);
}

foreach (['consecutive', 'cadastral_code', 'payer_identification', 'issued_at', 'concept', 'total', 'years'] as $field) {
    if (! isset($input[$field]) || $input[$field] === '' || $input[$field] === []) {
        respond(422, ['error' => "Missing field: {$field}"]);
    }
}

if (! is_numeric($input['consecutive']) || (int) $input['consecutive'] <= 0) {
    respond(422, ['error' => 'consecutive must be a positive integer']);
}

if (! is_numeric($input['total'])) {
    respond(422, ['error' => 'total must be numeric']);
}

if (! is_array($input['years']) || ! strtotime((string) $input['issued_at'])) {
    respond(422, ['error' => 'years must be a list and issued_at a valid date']);
}

const YEAR_AMOUNT_FIELDS = [
    'appraisal', 'rate_per_mille',
    'predial', 'predial_interest', 'predial_interest_discount', 'incentive_discount',
    'bomberil', 'bomberil_interest', 'bomberil_interest_discount',
    'ambiental', 'ambiental_interest', 'ambiental_interest_discount',
    'street_lighting', 'administrative_charge', 'total',
];

$years = [];

foreach ($input['years'] as $year) {
    if (! isset($year['fiscal_year']) || ! is_numeric($year['fiscal_year'])) {
        respond(422, ['error' => 'Every year needs a numeric fiscal_year.']);
    }

    $row = ['fiscal_year' => (string) (int) $year['fiscal_year']];

    foreach (YEAR_AMOUNT_FIELDS as $field) {
        if (! isset($year[$field]) || ! is_numeric($year[$field])) {
            respond(422, ['error' => "Year {$row['fiscal_year']} needs a numeric {$field}."]);
        }

        $row[$field] = round((float) $year[$field], 2);
    }

    $years[$row['fiscal_year']] = $row;
}

$years = array_values($years);
$sum = fn (string $field) => round(array_sum(array_column($years, $field)), 2);

if ($sum('total') !== round((float) $input['total'], 2)) {
    respond(422, ['error' => "The yearly totals ({$sum('total')}) do not add up to the invoice total {$input['total']}."]);
}

$idPredial = (int) $input['consecutive'];
$cadastralCode = substr((string) $input['cadastral_code'], 0, 30);
$payer = substr((string) $input['payer_identification'], 0, 30);
$issuedAt = date('Y-m-d', strtotime((string) $input['issued_at']));
$issuedYear = substr($issuedAt, 0, 4);
$concept = substr((string) $input['concept'], 0, 200);
$ord = sprintf('%03d', (int) ($input['owner_order'] ?? 0));
$tot = sprintf('%03d', (int) ($input['owner_total'] ?? 0));
$user = substr((string) ($input['user'] ?? 'AMS'), 0, 50);
$moratoriumRate = (float) ($input['moratorium_rate'] ?? 0);
$incentiveRate = (float) ($input['incentive_discount_rate'] ?? 0);
$taxRate = (float) ($input['property_tax_rate'] ?? 0);

$totalInterest = round($sum('predial_interest') + $sum('bomberil_interest') + $sum('ambiental_interest'), 2);
$totalDiscounts = round(
    $sum('incentive_discount') + $sum('predial_interest_discount') + $sum('bomberil_interest_discount') + $sum('ambiental_interest_discount'),
    2
);
$totalPredial = $sum('predial');
$totalBomberil = $sum('bomberil');
$totalAmbiental = $sum('ambiental');
$totalInvoice = round((float) $input['total'], 2);
$totalPredialInterest = $sum('predial_interest');
$totalBomberilInterest = $sum('bomberil_interest');
$totalAmbientalInterest = $sum('ambiental_interest');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$linkbd = null;

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');
    $linkbd->begin_transaction();

    $stmt = $linkbd->prepare('SELECT estado FROM tesoliquidapredial WHERE idpredial = ? FOR UPDATE');
    $stmt->bind_param('i', $idPredial);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if ($existing && $existing['estado'] !== 'S') {
        $linkbd->rollback();
        respond(200, ['ok' => true, 'idpredial' => $idPredial, 'skipped' => true, 'estado' => $existing['estado']]);
    }

    if ($existing) {
        foreach (['DELETE FROM tesoliquidapredial_det WHERE idpredial = ?', 'DELETE FROM tesoliquidapredial_desc WHERE id_predial = ?', 'DELETE FROM tesoliquidapredial WHERE idpredial = ?'] as $sql) {
            $stmt = $linkbd->prepare($sql);
            $stmt->bind_param('i', $idPredial);
            $stmt->execute();
        }
    }

    $stmt = $linkbd->prepare(
        "INSERT INTO tesoliquidapredial
            (idpredial, codigocatastral, fecha, vigencia, tercero, tasamora, descuento, tasapredial,
             totaliquida, totalpredial, totalbomb, totalmedio, totalinteres, intpredial, intbomb, intmedio,
             totaldescuentos, concepto, estado, ord, tot)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?)"
    );
    $stmt->bind_param(
        'issssdddddddddddd' . 'sss',
        $idPredial,
        $cadastralCode,
        $issuedAt,
        $issuedYear,
        $payer,
        $moratoriumRate,
        $incentiveRate,
        $taxRate,
        $totalInvoice,
        $totalPredial,
        $totalBomberil,
        $totalAmbiental,
        $totalInterest,
        $totalPredialInterest,
        $totalBomberilInterest,
        $totalAmbientalInterest,
        $totalDiscounts,
        $concept,
        $ord,
        $tot
    );
    $stmt->execute();

    $insertDetail = $linkbd->prepare(
        "INSERT INTO tesoliquidapredial_det
            (idpredial, vigliquidada, avaluo, tasav, predial, intpredial, bomberil, intbomb,
             medioambiente, intmedioambiente, descuentos, totaliquidavig, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S')"
    );
    $insertDiscount = $linkbd->prepare(
        "INSERT INTO tesoliquidapredial_desc
            (id_predial, cod_catastral, vigencia, descuentointpredial, descuentointbomberil, descuentointambiental,
             val_alumbrado, cobro_papeleria, estado, user)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S', ?)"
    );

    foreach ($years as $y) {
        $insertDetail->bind_param(
            'isdddddddddd',
            $idPredial,
            $y['fiscal_year'],
            $y['appraisal'],
            $y['rate_per_mille'],
            $y['predial'],
            $y['predial_interest'],
            $y['bomberil'],
            $y['bomberil_interest'],
            $y['ambiental'],
            $y['ambiental_interest'],
            $y['incentive_discount'],
            $y['total']
        );
        $insertDetail->execute();

        $insertDiscount->bind_param(
            'issddddds',
            $idPredial,
            $cadastralCode,
            $y['fiscal_year'],
            $y['predial_interest_discount'],
            $y['bomberil_interest_discount'],
            $y['ambiental_interest_discount'],
            $y['street_lighting'],
            $y['administrative_charge'],
            $user
        );
        $insertDiscount->execute();
    }

    $linkbd->commit();

    respond(200, ['ok' => true, 'idpredial' => $idPredial, 'skipped' => false]);
} catch (Throwable $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    respond(500, ['error' => $e->getMessage()]);
}
