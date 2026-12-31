<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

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
const YEAR_AMOUNT_FIELDS = [
    'appraisal', 'rate_per_mille',
    'property', 'property_interest', 'property_interest_discount', 'incentive_discount',
    'fire_department', 'fire_department_interest', 'fire_department_interest_discount',
    'environmental', 'environmental_interest', 'environmental_interest_discount',
    'street_lighting', 'administrative_charge', 'total',
];

/**
 * The names AMS deployments from before the nomenclature change send; the
 * fallback goes away with this mirror at the property tax retirement cutover.
 */
const PRE_RENAME_YEAR_AMOUNT_FIELDS = [
    'property' => 'predial',
    'property_interest' => 'predial_interest',
    'property_interest_discount' => 'predial_interest_discount',
    'fire_department' => 'bomberil',
    'fire_department_interest' => 'bomberil_interest',
    'fire_department_interest_discount' => 'bomberil_interest_discount',
    'environmental' => 'ambiental',
    'environmental_interest' => 'ambiental_interest',
    'environmental_interest_discount' => 'ambiental_interest_discount',
];

AmsEndpoint::post('property-tax-liquidations', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    $request->requireFields(['consecutive', 'cadastral_code', 'payer_identification', 'issued_at', 'concept', 'total', 'years']);

    if (! is_numeric($input['consecutive']) || (int) $input['consecutive'] <= 0) {
        throw new InvalidPayloadException('consecutive debe ser un entero positivo.');
    }

    if (! is_numeric($input['total'])) {
        throw new InvalidPayloadException('total debe ser numérico.');
    }

    if (! is_array($input['years']) || ! strtotime((string) $input['issued_at'])) {
        throw new InvalidPayloadException('years debe ser una lista e issued_at una fecha válida.');
    }

    $years = [];

    foreach ($input['years'] as $year) {
        if (! isset($year['fiscal_year']) || ! is_numeric($year['fiscal_year'])) {
            throw new InvalidPayloadException('Cada vigencia necesita un fiscal_year numérico.');
        }

        $row = ['fiscal_year' => (string) (int) $year['fiscal_year']];

        foreach (YEAR_AMOUNT_FIELDS as $field) {
            $value = $year[$field] ?? $year[PRE_RENAME_YEAR_AMOUNT_FIELDS[$field] ?? $field] ?? null;

            if (! is_numeric($value)) {
                throw new InvalidPayloadException("La vigencia {$row['fiscal_year']} necesita un {$field} numérico.");
            }

            $row[$field] = round((float) $value, 2);
        }

        $years[$row['fiscal_year']] = $row;
    }

    $years = array_values($years);
    $sum = fn (string $field) => round(array_sum(array_column($years, $field)), 2);

    if ($sum('total') !== round((float) $input['total'], 2)) {
        throw new AmountMismatch("Los totales de las vigencias ({$sum('total')}) no suman el total de la factura {$input['total']}.");
    }

    $consecutive = (int) $input['consecutive'];
    $cadastralCode = substr((string) $input['cadastral_code'], 0, 30);
    $payer = substr((string) $input['payer_identification'], 0, 30);
    $issuedAt = date('Y-m-d', strtotime((string) $input['issued_at']));
    $issuedYear = substr($issuedAt, 0, 4);
    $concept = substr((string) $input['concept'], 0, 200);
    $ownerOrder = sprintf('%03d', (int) ($input['owner_order'] ?? 0));
    $ownerTotal = sprintf('%03d', (int) ($input['owner_total'] ?? 0));
    $user = substr((string) ($input['user'] ?? 'AMS'), 0, 50);
    $moratoriumRate = (float) ($input['moratorium_rate'] ?? 0);
    $incentiveRate = (float) ($input['incentive_discount_rate'] ?? 0);
    $taxRate = (float) ($input['property_tax_rate'] ?? 0);

    $totalInterest = round($sum('property_interest') + $sum('fire_department_interest') + $sum('environmental_interest'), 2);
    $totalDiscounts = round(
        $sum('incentive_discount') + $sum('property_interest_discount') + $sum('fire_department_interest_discount') + $sum('environmental_interest_discount'),
        2
    );
    $totalProperty = $sum('property');
    $totalFireDepartment = $sum('fire_department');
    $totalEnvironmental = $sum('environmental');
    $totalInvoice = round((float) $input['total'], 2);
    $totalPropertyInterest = $sum('property_interest');
    $totalFireDepartmentInterest = $sum('fire_department_interest');
    $totalEnvironmentalInterest = $sum('environmental_interest');

    $con = $request->mysqli();
    $con->begin_transaction();

    $stmt = $con->prepare('SELECT estado FROM tesoliquidapredial WHERE idpredial = ? FOR UPDATE');
    $stmt->bind_param('i', $consecutive);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if ($existing && $existing['estado'] !== 'S') {
        $con->rollback();

        return AmsAnswer::done('synced', 'La copia ya está pagada o anulada; no se cambió.', [
            'consecutive' => $consecutive, 'skipped' => true, 'state' => $existing['estado'], 'replayed' => false,
        ]);
    }

    if ($existing) {
        foreach (['DELETE FROM tesoliquidapredial_det WHERE idpredial = ?', 'DELETE FROM tesoliquidapredial_desc WHERE id_predial = ?', 'DELETE FROM tesoliquidapredial WHERE idpredial = ?'] as $sql) {
            $stmt = $con->prepare($sql);
            $stmt->bind_param('i', $consecutive);
            $stmt->execute();
        }
    }

    $stmt = $con->prepare(
        "INSERT INTO tesoliquidapredial
            (idpredial, codigocatastral, fecha, vigencia, tercero, tasamora, descuento, tasapredial,
             totaliquida, totalpredial, totalbomb, totalmedio, totalinteres, intpredial, intbomb, intmedio,
             totaldescuentos, concepto, estado, ord, tot)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?)"
    );
    $stmt->bind_param(
        'issssdddddddddddd' . 'sss',
        $consecutive,
        $cadastralCode,
        $issuedAt,
        $issuedYear,
        $payer,
        $moratoriumRate,
        $incentiveRate,
        $taxRate,
        $totalInvoice,
        $totalProperty,
        $totalFireDepartment,
        $totalEnvironmental,
        $totalInterest,
        $totalPropertyInterest,
        $totalFireDepartmentInterest,
        $totalEnvironmentalInterest,
        $totalDiscounts,
        $concept,
        $ownerOrder,
        $ownerTotal
    );
    $stmt->execute();

    $insertDetail = $con->prepare(
        "INSERT INTO tesoliquidapredial_det
            (idpredial, vigliquidada, avaluo, tasav, predial, intpredial, bomberil, intbomb,
             medioambiente, intmedioambiente, descuentos, totaliquidavig, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S')"
    );
    $insertDiscount = $con->prepare(
        "INSERT INTO tesoliquidapredial_desc
            (id_predial, cod_catastral, vigencia, descuentointpredial, descuentointbomberil, descuentointambiental,
             val_alumbrado, cobro_papeleria, estado, user)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S', ?)"
    );

    foreach ($years as $year) {
        $insertDetail->bind_param(
            'isdddddddddd',
            $consecutive,
            $year['fiscal_year'],
            $year['appraisal'],
            $year['rate_per_mille'],
            $year['property'],
            $year['property_interest'],
            $year['fire_department'],
            $year['fire_department_interest'],
            $year['environmental'],
            $year['environmental_interest'],
            $year['incentive_discount'],
            $year['total']
        );
        $insertDetail->execute();

        $insertDiscount->bind_param(
            'issddddds',
            $consecutive,
            $cadastralCode,
            $year['fiscal_year'],
            $year['property_interest_discount'],
            $year['fire_department_interest_discount'],
            $year['environmental_interest_discount'],
            $year['street_lighting'],
            $year['administrative_charge'],
            $user
        );
        $insertDiscount->execute();
    }

    $con->commit();

    return AmsAnswer::done('synced', 'Copia actualizada.', [
        'consecutive' => $consecutive, 'skipped' => false, 'state' => 'S', 'replayed' => false,
    ]);
});
