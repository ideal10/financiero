<?php

namespace App\Treasury\PropertyTax\Accounting;

use DateTime;
use InvalidArgumentException;
use mysqli;
use RuntimeException;
use Throwable;

/**
 * Accounting for predial fiscal years whose debt AMS ended without a payment:
 * prescripción (comprobante type 18), exoneración (32) and exento (33). Used by
 * api/forgiveness-vouchers.php and api/exemption-vouchers.php and their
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
 * Each voucher type has its own write-off concepts (CONCEPTS), as the concept
 * catalog names them (`conceptoscontables`, modulo 4, tipo PR: PRESCRIPCION
 * 01-03, EXONERACION 04-06, EXENTO 07-09). The legacy screens disagree with
 * each other: teso-exoneracionpredios.php booked exoneraciones and exentos on
 * 01-03, and the cont-*-reflejar.php re-post screens mix sets (02/09/07 and
 * 08/09/07). The catalog names are the one consistent source.
 *
 * Other differences from the legacy screens: amounts arrive in the payload (AMS
 * computed each year with its own rate, where the legacy screen reused the
 * current year's), and each call is recorded in `ams_settlement_vouchers` so
 * replays and reversals are idempotent.
 */
final class SettlementVoucherAccounting
{
    public const FORGIVENESS = 18;

    public const EXONERATION = 32;

    public const EXEMPTION = 33;

    /** Write-off concept (`conceptoscontables_det.codigo`, tipo PR) per voucher type and amount. */
    public const CONCEPTS = [
        self::FORGIVENESS => ['predial' => '01', 'bomberil' => '02', 'ambiental' => '03'],
        self::EXONERATION => ['predial' => '04', 'bomberil' => '05', 'ambiental' => '06'],
        self::EXEMPTION => ['predial' => '07', 'bomberil' => '08', 'ambiental' => '09'],
    ];

    /**
     * The write-off concepts of a voucher type. An unknown type is refused
     * rather than booked on another type's accounts.
     *
     * @return array{predial: string, bomberil: string, ambiental: string}
     */
    public static function concepts(int $tipoComp): array
    {
        if (! isset(self::CONCEPTS[$tipoComp])) {
            throw new InvalidArgumentException("No write-off concepts are defined for comprobante type {$tipoComp}.");
        }

        return self::CONCEPTS[$tipoComp];
    }

    /**
     * Validates the shared payload fields and returns the per-fiscal-year
     * amounts.
     *
     * @param array<string, mixed> $input
     *
     * @return array<int, array<string, int|float|bool>>
     *
     * @throws InvalidPayloadException
     */
    public static function validate(array $input, string $consecutiveField): array
    {
        foreach ([$consecutiveField, 'codigo_catastro', 'date', 'assessments'] as $field) {
            if (! isset($input[$field]) || $input[$field] === '') {
                throw new InvalidPayloadException("Missing field: {$field}");
            }
        }

        if (! is_numeric($input[$consecutiveField])) {
            throw new InvalidPayloadException("{$consecutiveField} must be numeric");
        }

        $fecha = DateTime::createFromFormat('Y-m-d', (string) $input['date']);

        if (! $fecha || $fecha->format('Y-m-d') !== $input['date']) {
            throw new InvalidPayloadException('date must be a Y-m-d date');
        }

        if (! is_array($input['assessments']) || $input['assessments'] === []) {
            throw new InvalidPayloadException('assessments must be a non-empty list');
        }

        CashReceiptAccounting::validateAssessments($input['assessments'], 'assessment', false);

        try {
            return CashReceiptAccounting::summarizeAssessments($input['assessments']);
        } catch (InvalidArgumentException $e) {
            throw new InvalidPayloadException($e->getMessage(), 0, $e);
        }
    }

    /**
     * One row per AMS document already booked; its key is what makes a replay
     * safe.
     */
    public static function ensureRegistry(mysqli $con): void
    {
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
    public static function registryEntry(mysqli $con, int $tipoComp, int $amsConsecutive): ?array
    {
        $stmt = $con->prepare(
            'SELECT numerotipo, reversed_at FROM ams_settlement_vouchers WHERE tipo_comp = ? AND ams_consecutive = ?'
        );
        $stmt->bind_param('ii', $tipoComp, $amsConsecutive);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    /**
     * Accounts of a concept at its latest parametrization, whatever the
     * voucher's date, as AMS v0.1 chose them
     * (`PrescripcionController::selectCuentasContables`).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function conceptAccounts(mysqli $con, string $concepto): array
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
     * Builds the voucher lines; nothing is written. A concept with an amount
     * but no configured account is refused rather than silently left out.
     *
     * @param array<int, array<string, int|float|bool>> $vigencias from CashReceiptAccounting::summarizeAssessments()
     *
     * @return array<int, array{cuenta: string, cc: string, detalle: string, debito: float, credito: float}>
     */
    public static function lines(mysqli $con, int $tipoComp, array $vigencias, string $etiqueta, string $codigoCatastro): array
    {
        $conceptos = self::concepts($tipoComp);
        $lineas = [];

        foreach ($vigencias as $vigencia) {
            foreach ($conceptos as $campo => $concepto) {
                $valor = round((float) $vigencia[$campo], 2);

                if ($valor == 0.0) {
                    continue;
                }

                $cuentas = self::conceptAccounts($con, $concepto);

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
     * Writes the voucher and records it. The caller owns the transaction.
     * Every NOT NULL column is given a value, as AMS v0.1 did, so the inserts
     * do not depend on the server running without strict SQL mode.
     *
     * @param array<int, array{cuenta: string, cc: string, detalle: string, debito: float, credito: float}> $lineas
     */
    public static function record(
        mysqli $con,
        int $tipoComp,
        int $amsConsecutive,
        array $lineas,
        string $concepto,
        string $fecha,
        string $tercero,
        string $codigoCatastro
    ): int {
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
            $stmt->bind_param(
                'sssssddsiis',
                $idComp,
                $linea['cuenta'],
                $tercero,
                $linea['cc'],
                $linea['detalle'],
                $linea['debito'],
                $linea['credito'],
                $vigencia,
                $tipoComp,
                $numerotipo,
                $codigoCatastro
            );
            $stmt->execute();
        }

        $stmt = $con->prepare(
            'INSERT INTO ams_settlement_vouchers (tipo_comp, ams_consecutive, numerotipo, created_at) VALUES (?, ?, ?, NOW())'
        );
        $stmt->bind_param('iii', $tipoComp, $amsConsecutive, $numerotipo);
        $stmt->execute();

        return $numerotipo;
    }

    /**
     * Books a settlement voucher once per AMS document. Returns the response
     * body; a replay answers the voucher already booked.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     *
     * @throws InvalidPayloadException
     */
    public static function book(mysqli $con, array $input, string $consecutiveField, int $tipoComp, string $etiqueta): array
    {
        $vigencias = self::validate($input, $consecutiveField);
        $amsConsecutive = (int) $input[$consecutiveField];
        $codigoCatastro = (string) $input['codigo_catastro'];
        $fecha = (string) $input['date'];

        self::ensureRegistry($con);

        $existing = self::registryEntry($con, $tipoComp, $amsConsecutive);

        if ($existing) {
            return ['ok' => true, 'already_processed' => true, 'numerotipo' => (int) $existing['numerotipo']];
        }

        $tercero = (string) ($input['owner_identification'] ?? '');

        if ($tercero === '') {
            $tercero = (string) ($con->query("SELECT nit FROM configbasica WHERE estado = 'S' LIMIT 1")->fetch_assoc()['nit'] ?? '');
        }

        $lineas = self::lines($con, $tipoComp, $vigencias, $etiqueta, $codigoCatastro);

        if ($lineas === []) {
            throw new InvalidPayloadException('The assessments carry no predial, bomberil or ambiental principal to book.');
        }

        CashReceiptAccounting::assertBalanced($lineas);

        $con->begin_transaction();

        try {
            $numerotipo = self::record(
                $con,
                $tipoComp,
                $amsConsecutive,
                $lineas,
                strtoupper($etiqueta) . " No. {$amsConsecutive} COD CAT {$codigoCatastro}",
                $fecha,
                $tercero,
                $codigoCatastro
            );
            $con->commit();
        } catch (Throwable $e) {
            $con->rollback();

            throw $e;
        }

        return ['ok' => true, 'already_processed' => false, 'numerotipo' => $numerotipo];
    }

    /**
     * Voids (estado 0) the voucher booked for an AMS document, the way the
     * legacy annul screens deactivated them. Never touches tesoprediosavaluos:
     * AMS owns which years are outstanding. Idempotent. Returns the response
     * body.
     *
     * @return array<string, mixed>
     */
    public static function reverse(mysqli $con, int $tipoComp, int $amsConsecutive): array
    {
        if ($con->query("SHOW TABLES LIKE 'ams_settlement_vouchers'")->num_rows === 0) {
            return ['ok' => true, 'nothing_to_reverse' => true];
        }

        $registro = self::registryEntry($con, $tipoComp, $amsConsecutive);

        if (! $registro) {
            return ['ok' => true, 'nothing_to_reverse' => true];
        }

        if ($registro['reversed_at'] !== null) {
            return ['ok' => true, 'already_reversed' => true];
        }

        $numerotipo = (int) $registro['numerotipo'];
        $idComp = "{$tipoComp} {$numerotipo}";

        $con->begin_transaction();

        try {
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
        } catch (Throwable $e) {
            $con->rollback();

            throw $e;
        }

        return ['ok' => true, 'already_reversed' => false, 'numerotipo' => $numerotipo];
    }
}
