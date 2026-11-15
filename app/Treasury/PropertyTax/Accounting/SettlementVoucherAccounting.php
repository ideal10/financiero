<?php

namespace App\Treasury\PropertyTax\Accounting;

use DateTime;
use InvalidArgumentException;
use mysqli;
use RuntimeException;
use Throwable;

/**
 * Accounting for property tax fiscal years whose debt AMS ended without a
 * payment: forgiveness (prescripción, comprobante type 18), exoneration (32)
 * and exemption (exento, 33). Used by api/forgiveness-vouchers.php and
 * api/exemption-vouchers.php and their reversals.
 *
 * The rules are AMS v0.1's (`PrescripcionController::store`), themselves the
 * legacy screens' (teso-prescripciones.php, teso-exoneracionpredios.php): per
 * fiscal year, the principal of the property tax, fire department surcharge
 * and environmental surcharge is booked on the concept's accounts in
 * `conceptoscontables_det` (modulo 4, tipo PR), on the debit side when the
 * account row has debito = 'S' and on the credit side otherwise. Interest and
 * street lighting were never booked there and still are not.
 *
 * Amounts arrive as AMS assessments and are summarized with
 * CashReceiptAccounting::summarizeAssessments(); only the `property`,
 * `fire_department` and `environmental` amounts are booked.
 *
 * Each voucher type has its own write-off concepts (CONCEPTS), as the concept
 * catalog names them (`conceptoscontables`, modulo 4, tipo PR: PRESCRIPCION
 * 01-03, EXONERACION 04-06, EXENTO 07-09). The legacy screens disagree with
 * each other: teso-exoneracionpredios.php booked exonerations and exemptions
 * on 01-03, and the cont-*-reflejar.php re-post screens mix sets (02/09/07 and
 * 08/09/07). The catalog names are the one consistent source.
 *
 * Other differences from the legacy screens: amounts arrive in the payload
 * (AMS computed each year with its own rate, where the legacy screen reused
 * the current year's), and each call is recorded in `ams_settlement_vouchers`
 * so replays and reversals are idempotent.
 */
final class SettlementVoucherAccounting
{
    public const FORGIVENESS = 18;

    public const EXONERATION = 32;

    public const EXEMPTION = 33;

    /** Write-off concept (`conceptoscontables_det.codigo`, tipo PR) per voucher type and AMS amount. */
    public const CONCEPTS = [
        self::FORGIVENESS => ['property' => '01', 'fire_department' => '02', 'environmental' => '03'],
        self::EXONERATION => ['property' => '04', 'fire_department' => '05', 'environmental' => '06'],
        self::EXEMPTION => ['property' => '07', 'fire_department' => '08', 'environmental' => '09'],
    ];

    /** How each amount is named in the voucher line descriptions, which stay as the legacy screens wrote them. */
    private const DESCRIPTION_BY_AMOUNT = [
        'property' => 'PREDIAL',
        'fire_department' => 'BOMBERIL',
        'environmental' => 'AMBIENTAL',
    ];

    /**
     * The write-off concepts of a voucher type. An unknown type is refused
     * rather than booked on another type's accounts.
     *
     * @return array{property: string, fire_department: string, environmental: string}
     */
    public static function concepts(int $voucherType): array
    {
        if (! isset(self::CONCEPTS[$voucherType])) {
            throw new InvalidArgumentException("No write-off concepts are defined for comprobante type {$voucherType}.");
        }

        return self::CONCEPTS[$voucherType];
    }

    /**
     * The cadastral code AMS sent. AMS deployments from before the
     * nomenclature change still send it as `codigo_catastro`; that fallback
     * goes away with the property tax retirement cutover.
     *
     * @param array<string, mixed> $input
     */
    public static function cadastralCode(array $input): string
    {
        return (string) ($input['cadastral_code'] ?? $input['codigo_catastro'] ?? '');
    }

    /**
     * Validates the shared payload fields and returns the year amounts.
     *
     * @param array<string, mixed> $input
     *
     * @return array<int, array<string, int|float|bool>>
     *
     * @throws InvalidPayloadException
     */
    public static function validate(array $input, string $consecutiveField): array
    {
        foreach ([$consecutiveField, 'date', 'assessments'] as $field) {
            if (! isset($input[$field]) || $input[$field] === '') {
                throw new InvalidPayloadException("Missing field: {$field}");
            }
        }

        if (self::cadastralCode($input) === '') {
            throw new InvalidPayloadException('Missing field: cadastral_code');
        }

        if (! is_numeric($input[$consecutiveField])) {
            throw new InvalidPayloadException("{$consecutiveField} must be numeric");
        }

        $date = DateTime::createFromFormat('Y-m-d', (string) $input['date']);

        if (! $date || $date->format('Y-m-d') !== $input['date']) {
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
     * The voucher already booked for an AMS document, if any.
     *
     * @return array{voucher_number: int, reversed_at: string|null}|null
     */
    public static function registryEntry(mysqli $con, int $voucherType, int $amsConsecutive): ?array
    {
        $stmt = $con->prepare(
            'SELECT numerotipo, reversed_at FROM ams_settlement_vouchers WHERE tipo_comp = ? AND ams_consecutive = ?'
        );
        $stmt->bind_param('ii', $voucherType, $amsConsecutive);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        return $row ? ['voucher_number' => (int) $row['numerotipo'], 'reversed_at' => $row['reversed_at']] : null;
    }

    /**
     * Accounts of a concept at its latest parametrization, whatever the
     * voucher's date, as AMS v0.1 chose them
     * (`PrescripcionController::selectCuentasContables`).
     *
     * @return array<int, array{account: string, cost_center: string, is_debit: bool}>
     */
    public static function conceptAccounts(mysqli $con, string $concept): array
    {
        $stmt = $con->prepare(
            "SELECT cuenta, cc, debito FROM conceptoscontables_det
             WHERE estado = 'S' AND modulo = '4' AND tipo = 'PR' AND tipocuenta = 'N' AND codigo = ?
             AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det
                                 WHERE estado = 'S' AND modulo = '4' AND tipo = 'PR' AND tipocuenta = 'N' AND codigo = ?)"
        );
        $stmt->bind_param('ss', $concept, $concept);
        $stmt->execute();

        return array_map(function (array $row): array {
            return [
                'account' => (string) $row['cuenta'],
                'cost_center' => (string) ($row['cc'] ?: CashReceiptAccounting::COST_CENTER),
                'is_debit' => $row['debito'] === 'S',
            ];
        }, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    /**
     * Builds the voucher lines; nothing is written. A concept with an amount
     * but no configured account is refused rather than silently left out.
     *
     * @param array<int, array<string, int|float|bool>> $years year amounts
     *
     * @return array<int, array{account: string, cost_center: string, description: string, debit: float, credit: float}>
     */
    public static function lines(mysqli $con, int $voucherType, array $years, string $label, string $cadastralCode): array
    {
        $concepts = self::concepts($voucherType);
        $lines = [];

        foreach ($years as $year) {
            foreach ($concepts as $amountName => $concept) {
                $amount = round((float) $year[$amountName], 2);

                if ($amount == 0.0) {
                    continue;
                }

                $accounts = self::conceptAccounts($con, $concept);

                if ($accounts === []) {
                    throw new RuntimeException("No accounts are configured for accounting concept {$concept} (tipo PR).");
                }

                $description = strtoupper($label) . ' ' . self::DESCRIPTION_BY_AMOUNT[$amountName]
                    . " COD CAT {$cadastralCode} - {$year['fiscal_year']}";

                foreach ($accounts as $account) {
                    $lines[] = [
                        'account' => $account['account'],
                        'cost_center' => $account['cost_center'],
                        'description' => $description,
                        'debit' => $account['is_debit'] ? $amount : 0.0,
                        'credit' => $account['is_debit'] ? 0.0 : $amount,
                    ];
                }
            }
        }

        return $lines;
    }

    /**
     * Writes the voucher and records it. The caller owns the transaction.
     * Every NOT NULL column is given a value, as AMS v0.1 did, so the inserts
     * do not depend on the server running without strict SQL mode.
     *
     * @param array<int, array{account: string, cost_center: string, description: string, debit: float, credit: float}> $lines
     *
     * @return int the voucher number (`numerotipo`)
     */
    public static function record(
        mysqli $con,
        int $voucherType,
        int $amsConsecutive,
        array $lines,
        string $concept,
        string $date,
        string $thirdParty,
        string $cadastralCode
    ): int {
        $result = $con->query("SELECT MAX(numerotipo) AS latest FROM comprobante_cab WHERE tipo_comp = {$voucherType} FOR UPDATE");
        $voucherNumber = ((int) ($result->fetch_assoc()['latest'] ?? 0)) + 1;

        $totalDebit = array_sum(array_column($lines, 'debit'));
        $totalCredit = array_sum(array_column($lines, 'credit'));

        $stmt = $con->prepare(
            'INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1)'
        );
        $stmt->bind_param('iissddd', $voucherNumber, $voucherType, $date, $concept, $totalDebit, $totalDebit, $totalCredit);
        $stmt->execute();

        $voucherId = "{$voucherType} {$voucherNumber}";
        $year = substr($date, 0, 4);
        $stmt = $con->prepare(
            "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado,
                vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
             VALUES (?, ?, ?, ?, ?, '', ?, ?, 1, ?, ?, ?, 0, 0, ?)"
        );

        foreach ($lines as $line) {
            $stmt->bind_param(
                'sssssddsiis',
                $voucherId,
                $line['account'],
                $thirdParty,
                $line['cost_center'],
                $line['description'],
                $line['debit'],
                $line['credit'],
                $year,
                $voucherType,
                $voucherNumber,
                $cadastralCode
            );
            $stmt->execute();
        }

        $stmt = $con->prepare(
            'INSERT INTO ams_settlement_vouchers (tipo_comp, ams_consecutive, numerotipo, created_at) VALUES (?, ?, ?, NOW())'
        );
        $stmt->bind_param('iii', $voucherType, $amsConsecutive, $voucherNumber);
        $stmt->execute();

        return $voucherNumber;
    }

    /**
     * Books a settlement voucher once per AMS document. Returns the response
     * body (its `numerotipo` key is the one AMS reads); a replay answers the
     * voucher already booked.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     *
     * @throws InvalidPayloadException
     */
    public static function book(mysqli $con, array $input, string $consecutiveField, int $voucherType, string $label): array
    {
        $years = self::validate($input, $consecutiveField);
        $amsConsecutive = (int) $input[$consecutiveField];
        $cadastralCode = self::cadastralCode($input);
        $date = (string) $input['date'];

        self::ensureRegistry($con);

        $existing = self::registryEntry($con, $voucherType, $amsConsecutive);

        if ($existing) {
            return ['ok' => true, 'already_processed' => true, 'numerotipo' => $existing['voucher_number']];
        }

        $thirdParty = (string) ($input['owner_identification'] ?? '');

        if ($thirdParty === '') {
            $result = $con->query("SELECT nit FROM configbasica WHERE estado = 'S' LIMIT 1");
            $thirdParty = (string) ($result->fetch_assoc()['nit'] ?? '');
        }

        $lines = self::lines($con, $voucherType, $years, $label, $cadastralCode);

        if ($lines === []) {
            throw new InvalidPayloadException(
                'The assessments carry no property, fire department or environmental principal to book.'
            );
        }

        CashReceiptAccounting::assertBalanced($lines);

        $con->begin_transaction();

        try {
            $voucherNumber = self::record(
                $con,
                $voucherType,
                $amsConsecutive,
                $lines,
                strtoupper($label) . " No. {$amsConsecutive} COD CAT {$cadastralCode}",
                $date,
                $thirdParty,
                $cadastralCode
            );
            $con->commit();
        } catch (Throwable $e) {
            $con->rollback();

            throw $e;
        }

        return ['ok' => true, 'already_processed' => false, 'numerotipo' => $voucherNumber];
    }

    /**
     * Voids (estado 0) the voucher booked for an AMS document, the way the
     * legacy annul screens deactivated them. Never touches tesoprediosavaluos:
     * AMS owns which years are outstanding. Idempotent. Returns the response
     * body.
     *
     * @return array<string, mixed>
     */
    public static function reverse(mysqli $con, int $voucherType, int $amsConsecutive): array
    {
        if ($con->query("SHOW TABLES LIKE 'ams_settlement_vouchers'")->num_rows === 0) {
            return ['ok' => true, 'nothing_to_reverse' => true];
        }

        $entry = self::registryEntry($con, $voucherType, $amsConsecutive);

        if (! $entry) {
            return ['ok' => true, 'nothing_to_reverse' => true];
        }

        if ($entry['reversed_at'] !== null) {
            return ['ok' => true, 'already_reversed' => true];
        }

        $voucherNumber = $entry['voucher_number'];
        $voucherId = "{$voucherType} {$voucherNumber}";

        $con->begin_transaction();

        try {
            $stmt = $con->prepare('UPDATE comprobante_cab SET estado = 0 WHERE tipo_comp = ? AND numerotipo = ?');
            $stmt->bind_param('ii', $voucherType, $voucherNumber);
            $stmt->execute();

            $stmt = $con->prepare("UPDATE comprobante_det SET estado = '0' WHERE id_comp = ?");
            $stmt->bind_param('s', $voucherId);
            $stmt->execute();

            $stmt = $con->prepare(
                'UPDATE ams_settlement_vouchers SET reversed_at = NOW() WHERE tipo_comp = ? AND ams_consecutive = ?'
            );
            $stmt->bind_param('ii', $voucherType, $amsConsecutive);
            $stmt->execute();

            $con->commit();
        } catch (Throwable $e) {
            $con->rollback();

            throw $e;
        }

        return ['ok' => true, 'already_reversed' => false, 'numerotipo' => $voucherNumber];
    }
}
