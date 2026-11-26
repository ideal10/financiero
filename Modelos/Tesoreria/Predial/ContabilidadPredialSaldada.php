<?php

/**
 * Accounting for predial fiscal years whose debt AMS ended without a payment:
 * prescripción (comprobante type 18), exoneración (32) and exento (33). Shared
 * by api/forgiveness-vouchers.php and api/exemption-vouchers.php and their
 * reversals.
 *
 * The rules are AMS v0.1's (`PrescripcionController::store`), themselves the
 * legacy screens' (teso-prescripciones.php, teso-exoneracionpredios.php): per
 * fiscal year, the principal of predial, bomberil and sobretasa ambiental is
 * booked on the concept's accounts in `conceptoscontables_det` (modulo 4, tipo
 * PR), on the debit side when the account row has debito = 'S' and on the
 * credit side otherwise. Interest and street lighting were never booked there
 * and still are not.
 *
 * Each voucher type has its own write-off concepts (PREDIAL_SALDADA_CONCEPTOS),
 * as the concept catalog names them (`conceptoscontables`, modulo 4, tipo PR:
 * PRESCRIPCION 01-03, EXONERACION 04-06, EXENTO 07-09). The legacy screens
 * disagree with each other: teso-exoneracionpredios.php booked exoneraciones
 * and exentos on 01-03, and the cont-*-reflejar.php re-post screens mix sets
 * (02/09/07 and 08/09/07). The catalog names are the one consistent source.
 *
 * Other differences from the legacy screens: amounts arrive in the payload (AMS
 * computed each year with its own rate, where the legacy screen reused the
 * current year's), and each call is recorded in `ams_settlement_vouchers` so
 * replays and reversals are idempotent.
 */

require_once __DIR__ . '/ContabilidadPredialShared.php';

const PREDIAL_TIPO_COMP_PRESCRIPCION = 18;
const PREDIAL_TIPO_COMP_EXONERACION = 32;
const PREDIAL_TIPO_COMP_EXENTO = 33;

/** Write-off concept (`conceptoscontables_det.codigo`, tipo PR) per voucher type and amount. */
const PREDIAL_SALDADA_CONCEPTOS = [
    PREDIAL_TIPO_COMP_PRESCRIPCION => ['predial' => '01', 'bomberil' => '02', 'ambiental' => '03'],
    PREDIAL_TIPO_COMP_EXONERACION => ['predial' => '04', 'bomberil' => '05', 'ambiental' => '06'],
    PREDIAL_TIPO_COMP_EXENTO => ['predial' => '07', 'bomberil' => '08', 'ambiental' => '09'],
];

/**
 * The write-off concepts of a voucher type. An unknown type is refused rather
 * than booked on another type's accounts.
 *
 * @return array{predial: string, bomberil: string, ambiental: string}
 */
function predial_saldada_conceptos(int $tipoComp): array
{
    if (! isset(PREDIAL_SALDADA_CONCEPTOS[$tipoComp])) {
        throw new InvalidArgumentException("No write-off concepts are defined for comprobante type {$tipoComp}.");
    }

    return PREDIAL_SALDADA_CONCEPTOS[$tipoComp];
}

function predial_saldada_responder(int $status, array $body)
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

/**
 * Validates the shared payload fields and returns the per-fiscal-year amounts.
 *
 * @return array<int, array<string, int|float>>
 */
function predial_saldada_validar(array $input, string $consecutiveField): array
{
    foreach ([$consecutiveField, 'codigo_catastro', 'date', 'assessments'] as $field) {
        if (! isset($input[$field]) || $input[$field] === '') {
            predial_saldada_responder(422, ['error' => "Missing field: {$field}"]);
        }
    }

    if (! is_numeric($input[$consecutiveField])) {
        predial_saldada_responder(422, ['error' => "{$consecutiveField} must be numeric"]);
    }

    $fecha = DateTime::createFromFormat('Y-m-d', (string) $input['date']);

    if (! $fecha || $fecha->format('Y-m-d') !== $input['date']) {
        predial_saldada_responder(422, ['error' => 'date must be a Y-m-d date']);
    }

    if (! is_array($input['assessments']) || $input['assessments'] === []) {
        predial_saldada_responder(422, ['error' => 'assessments must be a non-empty list']);
    }

    foreach ($input['assessments'] as $assessment) {
        if (! isset($assessment['fiscal_year'], $assessment['details']) || ! is_array($assessment['details'])) {
            predial_saldada_responder(422, ['error' => 'Every assessment needs fiscal_year and a details list.']);
        }

        foreach ($assessment['details'] as $detail) {
            foreach (['type', 'net_value', 'incentive_discount', 'interest', 'interest_discount', 'total'] as $field) {
                if (! array_key_exists($field, $detail) || ($field !== 'type' && ! is_numeric($detail[$field]))) {
                    predial_saldada_responder(422, ['error' => "Every detail needs a valid {$field}."]);
                }
            }
        }
    }

    try {
        return predial_resumen_por_vigencia($input['assessments']);
    } catch (InvalidArgumentException $e) {
        predial_saldada_responder(422, ['error' => $e->getMessage()]);
    }
}

function predial_saldada_crear_registro(mysqli $con): void
{
    // One row per AMS document already booked; its key is what makes a replay safe.
    $con->query(
        'CREATE TABLE IF NOT EXISTS ams_settlement_vouchers (
            tipo_comp INT NOT NULL,
            ams_consecutive INT NOT NULL,
            numerotipo INT NOT NULL,
            created_at DATETIME NOT NULL,
            reversed_at DATETIME NULL,
            PRIMARY KEY (tipo_comp, ams_consecutive)
        )'
    );
}

/**
 * @return array{numerotipo: int, reversed_at: string|null}|null
 */
function predial_saldada_registro(mysqli $con, int $tipoComp, int $amsConsecutive): ?array
{
    $stmt = $con->prepare('SELECT numerotipo, reversed_at FROM ams_settlement_vouchers WHERE tipo_comp = ? AND ams_consecutive = ?');
    $stmt->bind_param('ii', $tipoComp, $amsConsecutive);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc() ?: null;
}

/**
 * Accounts of a concept at its latest parametrization, whatever the voucher's
 * date, as AMS v0.1 chose them (`PrescripcionController::selectCuentasContables`).
 *
 * @return array<int, array<string, mixed>>
 */
function predial_saldada_cuentas(mysqli $con, string $concepto): array
{
    $stmt = $con->prepare(
        "SELECT cuenta, cc, debito FROM conceptoscontables_det
         WHERE estado = 'S' AND modulo = '4' AND tipo = 'PR' AND tipocuenta = 'N' AND codigo = ?
         AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det
                             WHERE estado = 'S' AND modulo = '4' AND tipo = 'PR' AND tipocuenta = 'N' AND codigo = ?)"
    );
    $stmt->bind_param('ss', $concepto, $concepto);
    $stmt->execute();

    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Builds the voucher lines; nothing is written. A concept with an amount but no
 * configured account is refused rather than silently left out.
 *
 * @param  array<int, array<string, int|float>>  $vigencias  from predial_resumen_por_vigencia()
 * @return array<int, array{cuenta: string, cc: string, detalle: string, debito: float, credito: float}>
 */
function predial_saldada_lineas(mysqli $con, int $tipoComp, array $vigencias, string $etiqueta, string $codigoCatastro): array
{
    $conceptos = predial_saldada_conceptos($tipoComp);
    $lineas = [];

    foreach ($vigencias as $vigencia) {
        foreach ($conceptos as $campo => $concepto) {
            $valor = round((float) $vigencia[$campo], 2);

            if ($valor == 0.0) {
                continue;
            }

            $cuentas = predial_saldada_cuentas($con, $concepto);

            if ($cuentas === []) {
                throw new RuntimeException("No hay cuentas contables configuradas para el concepto {$concepto} (tipo PR).");
            }

            foreach ($cuentas as $cuenta) {
                $lineas[] = [
                    'cuenta' => (string) $cuenta['cuenta'],
                    'cc' => (string) ($cuenta['cc'] ?: '01'),
                    'detalle' => strtoupper("{$etiqueta} {$campo}") . " COD CAT {$codigoCatastro} - {$vigencia['vigencia']}",
                    'debito' => $cuenta['debito'] === 'S' ? $valor : 0.0,
                    'credito' => $cuenta['debito'] === 'S' ? 0.0 : $valor,
                ];
            }
        }
    }

    return $lineas;
}

/**
 * Writes the voucher and records it. The caller owns the transaction. Every
 * NOT NULL column is given a value, as AMS v0.1 did, so the inserts do not
 * depend on the server running without strict SQL mode.
 *
 * @param  array<int, array{cuenta: string, cc: string, detalle: string, debito: float, credito: float}>  $lineas
 */
function predial_saldada_registrar(mysqli $con, int $tipoComp, int $amsConsecutive, array $lineas, string $concepto, string $fecha, string $tercero, string $codigoCatastro): int
{
    $result = $con->query("SELECT MAX(numerotipo) AS ultimo FROM comprobante_cab WHERE tipo_comp = {$tipoComp} FOR UPDATE");
    $numerotipo = ((int) ($result->fetch_assoc()['ultimo'] ?? 0)) + 1;

    $totalDebito = array_sum(array_column($lineas, 'debito'));
    $totalCredito = array_sum(array_column($lineas, 'credito'));

    $stmt = $con->prepare(
        'INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1)'
    );
    $stmt->bind_param('iissddd', $numerotipo, $tipoComp, $fecha, $concepto, $totalDebito, $totalDebito, $totalCredito);
    $stmt->execute();

    $idComp = "{$tipoComp} {$numerotipo}";
    $vigencia = substr($fecha, 0, 4);
    $stmt = $con->prepare(
        "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado,
            vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
         VALUES (?, ?, ?, ?, ?, '', ?, ?, 1, ?, ?, ?, 0, 0, ?)"
    );

    foreach ($lineas as $linea) {
        $stmt->bind_param('sssssddsiis', $idComp, $linea['cuenta'], $tercero, $linea['cc'], $linea['detalle'], $linea['debito'], $linea['credito'], $vigencia, $tipoComp, $numerotipo, $codigoCatastro);
        $stmt->execute();
    }

    $stmt = $con->prepare('INSERT INTO ams_settlement_vouchers (tipo_comp, ams_consecutive, numerotipo, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->bind_param('iii', $tipoComp, $amsConsecutive, $numerotipo);
    $stmt->execute();

    return $numerotipo;
}

/**
 * Books a settlement voucher once per AMS document and answers the request.
 */
function predial_saldada_contabilizar(array $input, string $consecutiveField, int $tipoComp, string $etiqueta)
{
    $vigencias = predial_saldada_validar($input, $consecutiveField);
    $amsConsecutive = (int) $input[$consecutiveField];
    $codigoCatastro = (string) $input['codigo_catastro'];
    $fecha = (string) $input['date'];

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $con = null;

    try {
        $con = conectar_v7();
        $con->set_charset('utf8');

        predial_saldada_crear_registro($con);

        if ($existing = predial_saldada_registro($con, $tipoComp, $amsConsecutive)) {
            predial_saldada_responder(200, ['ok' => true, 'already_processed' => true, 'numerotipo' => (int) $existing['numerotipo']]);
        }

        $tercero = (string) ($input['owner_identification'] ?? '');

        if ($tercero === '') {
            $tercero = (string) ($con->query("SELECT nit FROM configbasica WHERE estado = 'S' LIMIT 1")->fetch_assoc()['nit'] ?? '');
        }

        $lineas = predial_saldada_lineas($con, $tipoComp, $vigencias, $etiqueta, $codigoCatastro);

        if ($lineas === []) {
            predial_saldada_responder(422, ['error' => 'The assessments carry no predial, bomberil or ambiental principal to book.']);
        }

        predial_verificar_balance($lineas);

        $con->begin_transaction();
        $numerotipo = predial_saldada_registrar($con, $tipoComp, $amsConsecutive, $lineas, strtoupper($etiqueta) . " No. {$amsConsecutive} COD CAT {$codigoCatastro}", $fecha, $tercero, $codigoCatastro);
        $con->commit();

        predial_saldada_responder(200, ['ok' => true, 'already_processed' => false, 'numerotipo' => $numerotipo]);
    } catch (Throwable $e) {
        if ($con) {
            $con->rollback();
        }

        predial_saldada_responder(500, ['error' => $e->getMessage()]);
    }
}

/**
 * Voids (estado 0) the voucher booked for an AMS document, the way the legacy
 * annul screens deactivated them. Never touches tesoprediosavaluos: AMS owns
 * which years are outstanding. Idempotent.
 */
function predial_saldada_reversar(int $tipoComp, int $amsConsecutive)
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $con = null;

    try {
        $con = conectar_v7();
        $con->set_charset('utf8');

        if ($con->query("SHOW TABLES LIKE 'ams_settlement_vouchers'")->num_rows === 0) {
            predial_saldada_responder(200, ['ok' => true, 'nothing_to_reverse' => true]);
        }

        $registro = predial_saldada_registro($con, $tipoComp, $amsConsecutive);

        if (! $registro) {
            predial_saldada_responder(200, ['ok' => true, 'nothing_to_reverse' => true]);
        }

        if ($registro['reversed_at'] !== null) {
            predial_saldada_responder(200, ['ok' => true, 'already_reversed' => true]);
        }

        $numerotipo = (int) $registro['numerotipo'];
        $idComp = "{$tipoComp} {$numerotipo}";

        $con->begin_transaction();

        $stmt = $con->prepare('UPDATE comprobante_cab SET estado = 0 WHERE tipo_comp = ? AND numerotipo = ?');
        $stmt->bind_param('ii', $tipoComp, $numerotipo);
        $stmt->execute();

        $stmt = $con->prepare("UPDATE comprobante_det SET estado = '0' WHERE id_comp = ?");
        $stmt->bind_param('s', $idComp);
        $stmt->execute();

        $stmt = $con->prepare('UPDATE ams_settlement_vouchers SET reversed_at = NOW() WHERE tipo_comp = ? AND ams_consecutive = ?');
        $stmt->bind_param('ii', $tipoComp, $amsConsecutive);
        $stmt->execute();

        $con->commit();

        predial_saldada_responder(200, ['ok' => true, 'already_reversed' => false, 'numerotipo' => $numerotipo]);
    } catch (Throwable $e) {
        if ($con) {
            $con->rollback();
        }

        predial_saldada_responder(500, ['error' => $e->getMessage()]);
    }
}
