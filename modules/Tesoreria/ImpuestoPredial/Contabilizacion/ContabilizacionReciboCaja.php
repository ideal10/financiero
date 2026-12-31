<?php

namespace Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;

/**
 * Accounting entries for a property tax cash receipt (`tesoreciboscaja`,
 * comprobante type 5): electronic payments (api/electronic-payment-voucher.php),
 * agreement payments booked from AMS (api/agreement-payment-voucher.php) and
 * the cash-desk abono screen (Agreements\AgreementPaymentService).
 *
 * The concept-by-concept rules are AMS v0.1's
 * (`App\Helpers\Tesoreria\PredialTransactionContabilidad`), which are also the
 * cash desk's (teso-recibocaja.php): which accounts a concept hits comes from
 * `conceptoscontables_det`, and which income code / budget source it reports
 * under comes from `tesoingresos_predial_det`. Every amount collected ends up
 * debited on the account the caller passes in.
 *
 * Deliberate differences from v0.1:
 *   - amounts arrive from AMS (it already computed the assessments) instead of
 *     being read from the local `tesoliquidapredial*` tables;
 *   - the entries are built first and checked for balance and coverage before
 *     anything is written, and every statement is prepared;
 *   - an income code's concepts are read at that code's own latest year, one
 *     row per concept;
 *   - the receipt fee (AMS administrative charge) is booked on concept 35 when
 *     the tenant configures it, as the cash desk does; v0.1 left it out.
 *
 * Amounts use AMS's nomenclature. A fiscal year ("year amounts") is:
 *   fiscal_year, property, property_incentive_discount, property_interest,
 *   environmental, environmental_interest, environmental_charged,
 *   fire_department, fire_department_interest, street_lighting,
 *   administrative_charge, total
 * where each amount is the net value of the AMS assessment detail of that type,
 * and each interest is net of its interest discount.
 *
 * Built entries are:
 *   lines: account, description, debit, credit (comprobante_det)
 *   budget: account, amount, fiscal_year, income_code, source (pptorecibocajappto)
 *   receipt_details: income_code, amount (tesoreciboscaja_det)
 */
final class ContabilizacionReciboCaja
{
    public const VOUCHER_TYPE = 5;

    public const COST_CENTER = '01';

    public const MOVEMENT_TYPE = '101';

    /** Which amount of a fiscal year each income concept (`tesoingresos_predial_det.concepto`) books. */
    public const AMOUNT_BY_CONCEPT = [
        '20' => 'property',
        '21' => 'property',
        '22' => 'property',
        '23' => 'property',
        '24' => 'environmental',
        '25' => 'environmental',
        '26' => 'fire_department',
        '27' => 'fire_department',
        '28' => 'property_interest',
        '29' => 'environmental_interest',
        '30' => 'fire_department_interest',
        '34' => 'street_lighting',
    ];

    private const DETAIL_FIELDS = ['type', 'net_value', 'incentive_discount', 'interest', 'interest_discount', 'total'];

    private const DETAIL_TYPES = ['property', 'environmental', 'fire_department', 'street_lighting'];

    /** How each amount of a fiscal year is named to staff. */
    private const AMOUNT_LABELS = [
        'property' => 'predial',
        'property_interest' => 'interés del predial',
        'environmental' => 'sobretasa ambiental',
        'environmental_interest' => 'interés de la sobretasa ambiental',
        'fire_department' => 'sobretasa bomberil',
        'fire_department_interest' => 'interés de la sobretasa bomberil',
        'street_lighting' => 'alumbrado público',
    ];

    /**
     * Checks the assessment list AMS sends: each one needs a fiscal year and a
     * details list whose amounts are numeric.
     *
     * @param array<int, mixed> $assessments
     *
     * @throws InvalidPayloadException
     */
    public static function validateAssessments(array $assessments, string $noun = 'vigencia', bool $detailsRequired = true): void
    {
        foreach ($assessments as $assessment) {
            $hasDetails = isset($assessment['fiscal_year'], $assessment['details'])
                && is_array($assessment['details'])
                && (! $detailsRequired || $assessment['details'] !== []);

            if (! $hasDetails) {
                $list = $detailsRequired ? 'una lista details no vacía' : 'una lista details';

                throw new InvalidPayloadException('Cada ' . $noun . ' necesita fiscal_year y ' . $list . '.');
            }

            foreach ($assessment['details'] as $detail) {
                foreach (self::DETAIL_FIELDS as $field) {
                    if (! array_key_exists($field, $detail) || ($field !== 'type' && ! is_numeric($detail[$field]))) {
                        throw new InvalidPayloadException("Cada detalle necesita un {$field} válido.");
                    }
                }
            }
        }
    }

    /**
     * A fiscal year with every amount at zero.
     *
     * @return array<string, int|float|bool>
     */
    public static function emptyYear(int $fiscalYear): array
    {
        return [
            'fiscal_year' => $fiscalYear,
            'property' => 0.0,
            'property_incentive_discount' => 0.0,
            'property_interest' => 0.0,
            'environmental' => 0.0,
            'environmental_interest' => 0.0,
            'environmental_charged' => false,
            'fire_department' => 0.0,
            'fire_department_interest' => 0.0,
            'street_lighting' => 0.0,
            'administrative_charge' => 0.0,
            'total' => 0.0,
        ];
    }

    /**
     * Collapses AMS assessments (one per fiscal year, with their details) into
     * year amounts. `environmental_charged` tells whether AMS charged an
     * environmental detail that year, which is what v0.1's statute flag
     * (`estatutos.ambiental`) meant.
     *
     * @param array<int, array<string, mixed>> $assessments
     *
     * @return array<int, array<string, int|float|bool>>
     */
    public static function summarizeAssessments(array $assessments): array
    {
        $years = [];

        foreach ($assessments as $assessment) {
            $year = self::emptyYear((int) $assessment['fiscal_year']);

            foreach ($assessment['details'] as $detail) {
                $type = $detail['type'];

                if (! in_array($type, self::DETAIL_TYPES, true)) {
                    throw new InvalidPayloadException("Tipo de detalle desconocido: {$type}.");
                }

                $interest = (float) $detail['interest'] - (float) $detail['interest_discount'];

                $year[$type] += (float) $detail['net_value'];
                $year['total'] += (float) $detail['total'];

                if ($type === 'street_lighting') {
                    if ($interest != 0.0) {
                        // Street lighting has no interest concept in the chart; refuse rather than drop money.
                        throw new InvalidPayloadException('El interés del alumbrado público no tiene concepto contable.');
                    }

                    continue;
                }

                $year[$type . '_interest'] += $interest;

                if ($type === 'property') {
                    $year['property_incentive_discount'] += (float) $detail['incentive_discount'];
                } elseif ($type === 'environmental') {
                    $year['environmental_charged'] = true;
                }
            }

            $years[] = $year;
        }

        return $years;
    }

    /**
     * Puts the receipt fee on the latest fiscal year, inside that year's
     * total, where AMS also puts it on the invoice.
     *
     * @param array<int, array<string, int|float|bool>> $years year amounts
     *
     * @return array<int, array<string, int|float|bool>>
     */
    public static function assignAdministrativeCharge(array $years, float $charge): array
    {
        if ($charge <= 0 || $years === []) {
            return $years;
        }

        $latest = 0;

        foreach ($years as $index => $year) {
            if ($year['fiscal_year'] > $years[$latest]['fiscal_year']) {
                $latest = $index;
            }
        }

        $years[$latest]['administrative_charge'] = ($years[$latest]['administrative_charge'] ?? 0.0) + $charge;
        $years[$latest]['total'] += $charge;

        return $years;
    }

    /**
     * Income code (`tesoingresos_predial.codigo`) of a fiscal year: urban or
     * rural (cadastral codes starting with 00 are rural), current year or a
     * prior one.
     */
    public static function incomeCode(string $cadastralCode, bool $isCurrentYear): string
    {
        $isRural = substr($cadastralCode, 0, 2) === '00';

        if ($isCurrentYear) {
            return $isRural ? '03' : '01';
        }

        return $isRural ? '04' : '02';
    }

    /**
     * Concepts of an income code, read at that code's latest year.
     *
     * @return array<int, array{concept: string, budget_account: string, source: string}>
     */
    public static function incomeConcepts(mysqli $con, string $incomeCode): array
    {
        $stmt = $con->prepare('SELECT codigo FROM tesoingresos_predial WHERE codigo = ?');
        $stmt->bind_param('s', $incomeCode);
        $stmt->execute();

        if (! $stmt->get_result()->fetch_assoc()) {
            throw new MissingAccounts(
                "No existe el código de ingreso predial {$incomeCode} (tesoingresos_predial).",
                ["código de ingreso predial {$incomeCode}"]
            );
        }

        $stmt = $con->prepare(
            'SELECT concepto AS concept, cuentapres AS budget_account, fuente AS source FROM tesoingresos_predial_det
             WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = ?)
             GROUP BY concepto ORDER BY concepto ASC'
        );
        $stmt->bind_param('ss', $incomeCode, $incomeCode);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Accounts of a concept, at that concept's own latest parametrization date.
     *
     * @return array<int, array{account: string, is_debit: bool, is_credit: bool}>
     */
    public static function conceptAccounts(mysqli $con, string $concept): array
    {
        $stmt = $con->prepare(
            "SELECT cuenta, debito, credito FROM conceptoscontables_det
             WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'PR'
             AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det
                                 WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'PR')"
        );
        $stmt->bind_param('ss', $concept, $concept);
        $stmt->execute();

        return array_map(function (array $row): array {
            return [
                'account' => (string) $row['cuenta'],
                'is_debit' => $row['debito'] === 'S',
                'is_credit' => $row['credito'] === 'S',
            ];
        }, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    /**
     * Budget amount of the property tax itself for a fiscal year: the net
     * property tax, less the environmental surcharge in the years AMS charged
     * one, as v0.1 did.
     *
     * @param array<string, int|float|bool> $year year amounts
     */
    public static function propertyTaxBudget(array $year): float
    {
        $property = (float) $year['property'];
        $environmental = (float) $year['environmental'];
        $chargedByAms = array_key_exists('environmental_charged', $year)
            ? (bool) $year['environmental_charged']
            : $environmental > 0;

        return round($chargedByAms ? $property - $environmental : $property, 2);
    }

    /**
     * Accounting and budget lines of one fiscal year. Pure: the chart arrives
     * through `$incomeConcepts` and `$accountsOf`, nothing is read or written.
     *
     * The line descriptions are accounting data shown to financiero's
     * accountants, so they stay in Spanish, as the cash desk writes them.
     *
     * @param array<string, int|float|bool> $year year amounts
     * @param array<int, array{concept: string, budget_account: string, source: string}> $incomeConcepts
     * @param callable(string): array<int, array{account: string, is_debit: bool, is_credit: bool}> $accountsOf
     *
     * @return array{
     *     lines: array<int, array{account: string, description: string, debit: float, credit: float}>,
     *     budget: array<int, array{account: string, amount: float, fiscal_year: int, income_code: string, source: string}>,
     *     booked: array<string, bool>
     * }
     */
    public static function fiscalYearEntries(
        array $year,
        string $incomeCode,
        array $incomeConcepts,
        callable $accountsOf,
        string $debitAccount,
        int $currentYear
    ): array {
        $lines = [];
        $budget = [];
        $booked = [];
        $fiscalYear = $year['fiscal_year'];

        $debit = function (string $account, string $description, float $amount) use (&$lines): void {
            if ($amount != 0.0) {
                $lines[] = ['account' => $account, 'description' => $description, 'debit' => $amount, 'credit' => 0.0];
            }
        };
        $credit = function (string $account, string $description, float $amount) use (&$lines): void {
            if ($amount != 0.0) {
                $lines[] = ['account' => $account, 'description' => $description, 'debit' => 0.0, 'credit' => $amount];
            }
        };

        // Recognition + income: recognized on the concept's accounts, collected on the debit account.
        $recognize = function (
            array $accounts,
            string $description,
            string $recognitionDescription,
            float $amount
        ) use (
            $debit,
            $credit,
            $debitAccount
        ): void {
            foreach ($accounts as $account) {
                if ($account['is_credit']) {
                    $credit($account['account'], $recognitionDescription, $amount);

                    continue;
                }

                $debit($account['account'], $recognitionDescription, $amount);
                $credit($account['account'], $description, $amount);
                $debit($debitAccount, $description, $amount);
            }
        };

        // Environmental surcharge: liability accounts (class 2) settle straight against the debit account.
        $settleEnvironmental = function (
            array $accounts,
            string $description,
            string $recognitionDescription,
            float $amount
        ) use (
            $debit,
            $credit,
            $debitAccount,
            $recognize
        ): void {
            foreach ($accounts as $account) {
                if (substr($account['account'], 0, 1) !== '2') {
                    $recognize([$account], $description, $recognitionDescription, $amount);
                } elseif ($account['is_credit']) {
                    $credit($account['account'], $description, $amount);
                    $debit($debitAccount, $description, $amount);
                }
            }
        };

        foreach ($incomeConcepts as $incomeConcept) {
            $concept = (string) $incomeConcept['concept'];
            $budgetAmount = 0.0;
            $linesBefore = count($lines);

            switch ($concept) {
                // Property tax
                case '20':
                case '21':
                case '22':
                case '23':
                    $creditAmount = $year['property'] + $year['property_incentive_discount'];
                    $description = (in_array($concept, ['20', '21'], true)
                        ? 'Ingreso Impuesto Predial Vigente '
                        : 'Ingreso Impuesto Predial Otras Vigencias ') . $fiscalYear;

                    if ($creditAmount > 0) {
                        foreach ($accountsOf($concept) as $account) {
                            if ($account['is_debit']) {
                                $credit($account['account'], $description, $creditAmount);
                                $debit($debitAccount, $description, $year['property']);
                            }
                        }
                    }

                    $budgetAmount = self::propertyTaxBudget($year);
                    break;

                    // Environmental surcharge
                case '24':
                case '25':
                    $budgetAmount = $year['environmental'];

                    if ($year['environmental'] > 0) {
                        $settleEnvironmental(
                            $accountsOf($concept),
                            'Ingreso sobretasa ambiental ' . $fiscalYear,
                            'Reconocimiento de Ingreso Sobretasa Ambiental ' . $fiscalYear,
                            $year['environmental']
                        );
                    }
                    break;

                    // Fire department surcharge
                case '26':
                case '27':
                    $budgetAmount = $year['fire_department'];

                    if ($year['fire_department'] > 0) {
                        $recognize(
                            $accountsOf($concept),
                            'Ingreso sobretasa Bomberil ' . $fiscalYear,
                            'Reconocimiento de Ingreso Sobretasa Bomberil ' . $fiscalYear,
                            $year['fire_department']
                        );
                    }
                    break;

                    // Prompt-payment (incentive) discount
                case '31':
                    if ($year['property_incentive_discount'] > 0) {
                        foreach ($accountsOf($concept) as $account) {
                            if ($account['is_credit']) {
                                $debit(
                                    $account['account'],
                                    'Descuento Pronto Pago Predial ' . $fiscalYear,
                                    $year['property_incentive_discount']
                                );
                            }
                        }
                    }
                    break;

                    // Property tax interest
                case '28':
                    $budgetAmount = $year['property_interest'];

                    if ($year['property_interest'] > 0) {
                        $recognize(
                            $accountsOf($concept),
                            'Intereses Predial ' . $fiscalYear,
                            'Reconocimiento Intereses Predial ' . $fiscalYear,
                            $year['property_interest']
                        );
                    }
                    break;

                    // Fire department surcharge interest
                case '30':
                    $budgetAmount = $year['fire_department_interest'];

                    if ($year['fire_department_interest'] > 0) {
                        $recognize(
                            $accountsOf($concept),
                            'Intereses sobretasa bomberil ' . $fiscalYear,
                            'Reconocimiento Intereses sobretasa bomberil ' . $fiscalYear,
                            $year['fire_department_interest']
                        );
                    }
                    break;

                    // Environmental surcharge interest
                case '29':
                    $budgetAmount = $year['environmental_interest'];

                    if ($year['environmental_interest'] > 0) {
                        $settleEnvironmental(
                            $accountsOf($concept),
                            'Intereses sobretasa ambiental ' . $fiscalYear,
                            'Reconocimiento Intereses sobretasa ambiental ' . $fiscalYear,
                            $year['environmental_interest']
                        );
                    }
                    break;

                    // Street lighting
                case '34':
                    $budgetAmount = $year['street_lighting'];

                    if ($year['street_lighting'] > 0) {
                        $recognize(
                            $accountsOf($concept),
                            'Ingreso Impuesto sobre el Servicio de Alumbrado Publico ' . $fiscalYear,
                            'Reconocimiento Ingreso Impuesto sobre el Servicio de Alumbrado Publico ' . $fiscalYear,
                            $year['street_lighting']
                        );
                    }
                    break;

                    // Receipt fee (AMS administrative charge): only tenants that configure the concept book it.
                case '35':
                    $charge = (float) ($year['administrative_charge'] ?? 0.0);
                    $accounts = $charge > 0 ? $accountsOf($concept) : [];

                    if ($accounts !== []) {
                        $budgetAmount = $charge;
                        $recognize(
                            $accounts,
                            'Ingreso Impuesto sobre el Servicio de impresion de documentos ' . $fiscalYear,
                            'Reconocimiento de Ingreso Impuesto sobre el Servicio de impresion de documentos ' . $fiscalYear,
                            $charge
                        );
                    }
                    break;
            }

            if (count($lines) > $linesBefore && isset(self::AMOUNT_BY_CONCEPT[$concept])) {
                $booked[self::AMOUNT_BY_CONCEPT[$concept]] = true;
            }

            if ($budgetAmount > 0 && (string) ($incomeConcept['budget_account'] ?? '') !== '') {
                $budget[] = [
                    'account' => (string) $incomeConcept['budget_account'],
                    'amount' => (float) $budgetAmount,
                    'fiscal_year' => $currentYear,
                    'income_code' => $incomeCode,
                    'source' => (string) $incomeConcept['source'],
                ];
            }
        }

        return ['lines' => $lines, 'budget' => $budget, 'booked' => $booked];
    }

    /**
     * Builds the receipt's accounting lines, budget lines and receipt details
     * from year amounts, reading the chart through the two callables. Nothing
     * is written.
     *
     * @param callable(string): array<int, array{concept: string, budget_account: string, source: string}> $incomeConceptsOf
     * @param callable(string): array<int, array{account: string, is_debit: bool, is_credit: bool}> $accountsOf
     * @param array<int, array<string, int|float|bool>> $years year amounts
     *
     * @return array{
     *     lines: array<int, array{account: string, description: string, debit: float, credit: float}>,
     *     budget: array<int, array{account: string, amount: float, fiscal_year: int, income_code: string, source: string}>,
     *     receipt_details: array<int, array{income_code: string, amount: float}>
     * }
     */
    public static function buildEntriesWith(
        callable $incomeConceptsOf,
        callable $accountsOf,
        string $cadastralCode,
        array $years,
        string $debitAccount,
        int $currentYear
    ): array {
        $lines = [];
        $budget = [];
        $receiptDetails = [];

        foreach ($years as $year) {
            $incomeCode = self::incomeCode($cadastralCode, (int) $year['fiscal_year'] === $currentYear);
            $entries = self::fiscalYearEntries(
                $year,
                $incomeCode,
                $incomeConceptsOf($incomeCode),
                $accountsOf,
                $debitAccount,
                $currentYear
            );

            self::assertCovered($year, $entries['booked'], $incomeCode);

            $lines = array_merge($lines, $entries['lines']);
            $budget = array_merge($budget, $entries['budget']);
            $receiptDetails[] = ['income_code' => $incomeCode, 'amount' => (float) $year['total']];
        }

        return ['lines' => $lines, 'budget' => $budget, 'receipt_details' => $receiptDetails];
    }

    /**
     * buildEntriesWith() over the tenant's chart.
     *
     * @param array<int, array<string, int|float|bool>> $years year amounts
     *
     * @return array{
     *     lines: array<int, array{account: string, description: string, debit: float, credit: float}>,
     *     budget: array<int, array{account: string, amount: float, fiscal_year: int, income_code: string, source: string}>,
     *     receipt_details: array<int, array{income_code: string, amount: float}>
     * }
     */
    public static function buildEntries(
        mysqli $con,
        string $cadastralCode,
        array $years,
        string $debitAccount,
        int $currentYear
    ): array {
        $incomeConcepts = [];
        $accounts = [];

        $incomeConceptsOf = function (string $incomeCode) use ($con, &$incomeConcepts): array {
            return $incomeConcepts[$incomeCode] = $incomeConcepts[$incomeCode] ?? self::incomeConcepts($con, $incomeCode);
        };
        $accountsOf = function (string $concept) use ($con, &$accounts): array {
            return $accounts[$concept] = $accounts[$concept] ?? self::conceptAccounts($con, $concept);
        };

        return self::buildEntriesWith(
            $incomeConceptsOf,
            $accountsOf,
            $cadastralCode,
            $years,
            $debitAccount,
            $currentYear
        );
    }

    /**
     * The entries balance even when a concept is missing from the chart (that
     * money simply is not recorded), so every non-zero amount must have
     * produced lines. The receipt fee is the exception: a tenant without
     * concept 35 never booked it.
     *
     * @param array<string, int|float|bool> $year year amounts
     * @param array<string, bool> $booked
     */
    public static function assertCovered(array $year, array $booked, string $incomeCode): void
    {
        foreach (array_unique(array_values(self::AMOUNT_BY_CONCEPT)) as $amount) {
            if ($year[$amount] > 0 && empty($booked[$amount])) {
                $label = self::AMOUNT_LABELS[$amount];

                throw new MissingAccounts(
                    "Vigencia {$year['fiscal_year']}: {$label} ({$year[$amount]}) no generó asiento; "
                    . "falta el concepto contable o su cuenta en el código de ingreso predial {$incomeCode}.",
                    ["{$label} del código de ingreso predial {$incomeCode}"]
                );
            }
        }
    }

    /**
     * Entries must balance to the cent before anything is stored.
     *
     * @param array<int, array{debit: float, credit: float}> $lines
     */
    public static function assertBalanced(array $lines): void
    {
        if ($lines === []) {
            throw new MissingAccounts(
                'Los conceptos contables no generaron ningún asiento; revise tesoingresos_predial_det y conceptoscontables_det.'
            );
        }

        $debits = round(array_sum(array_column($lines, 'debit')), 2);
        $credits = round(array_sum(array_column($lines, 'credit')), 2);

        if ($debits !== $credits) {
            throw new MissingAccounts("El asiento no cuadra: débitos {$debits} y créditos {$credits}. Revise las cuentas de los conceptos contables.");
        }
    }

    /**
     * Writes the receipt header, its accounting and budget lines. The caller
     * owns the transaction. Returns the new receipt id (`id_recibos`).
     *
     * `$sourceConsecutive` is what the receipt collected (`id_recaudo`): the
     * AMS invoice or payment consecutive. Every NOT NULL column is given a
     * value, so the inserts do not depend on the server running without strict
     * SQL mode. The type 5 voucher, numbered as the receipt and with its date,
     * is written through ComprobanteStore, and the receipt keeps its id
     * (`id_comp`).
     *
     * @param array{
     *     lines: array<int, array{account: string, description: string, debit: float, credit: float}>,
     *     budget: array<int, array{account: string, amount: float, fiscal_year: int, income_code: string, source: string}>,
     *     receipt_details: array<int, array{income_code: string, amount: float}>
     * } $entries
     */
    public static function recordReceipt(
        mysqli $con,
        array $entries,
        string $concept,
        float $total,
        string $payerIdentification,
        string $bankAccount,
        int $sourceConsecutive,
        string $date,
        WriteGuard $guard
    ): int {
        $year = self::fiscalYear($date);
        $movementType = self::MOVEMENT_TYPE;
        $description = mb_substr($concept, 0, 100);
        $stmt = $con->prepare(
            "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor,
                estado, tipo, descripcion, usuario, tipo_mov)
             VALUES (0, ?, ?, ?, 'banco', '', ?, ?, 'S', 1, ?, 'AMS', ?)"
        );
        $stmt->bind_param('siisdss', $date, $year, $sourceConsecutive, $bankAccount, $total, $description, $movementType);
        $stmt->execute();
        $receiptId = (int) $con->insert_id;

        $voucherLines = array_map(
            fn (array $line): ComprobanteLine => ComprobanteLine::of(
                $line['account'],
                $payerIdentification,
                self::COST_CENTER,
                $line['description'],
                (float) $line['debit'],
                (float) $line['credit']
            ),
            $entries['lines']
        );
        $voucherId = (new ComprobanteStore($con))
            ->create(self::VOUCHER_TYPE, $receiptId, $date, $concept, $voucherLines, CabeceraTotals::Full, $guard)
            ->headerId;
        $stmt = $con->prepare('UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recibos = ?');
        $stmt->bind_param('ii', $voucherId, $receiptId);
        $stmt->execute();

        $stmt = $con->prepare(
            "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio,
                seccion_presupuestal, medio_pago, vigencia_gasto)
             VALUES (?, ?, ?, ?, 'N', ?, ?, '', '16', 'CSF', '1')"
        );

        foreach ($entries['budget'] as $line) {
            $budgetYear = (string) $line['fiscal_year'];
            $stmt->bind_param(
                'sidsss',
                $line['account'],
                $receiptId,
                $line['amount'],
                $budgetYear,
                $line['income_code'],
                $line['source']
            );
            $stmt->execute();
        }

        $stmt = $con->prepare("INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (?, ?, ?, 'S')");

        foreach ($entries['receipt_details'] as $detail) {
            $stmt->bind_param('isd', $receiptId, $detail['income_code'], $detail['amount']);
            $stmt->execute();
        }

        return $receiptId;
    }

    /**
     * Undoes recordReceipt(), or an ICA receipt, which writes the same
     * tables: the voucher is annulled, unless staff already did, the receipt
     * and its lines are marked 'N' and its budget lines deleted. The caller
     * owns the transaction.
     *
     * @throws InvalidComprobanteWrite when the voucher may not be annulled (closed period or bank reconciliation)
     */
    public static function voidReceipt(mysqli $con, int $receiptId, WriteGuard $guard): void
    {
        (new ComprobanteStore($con))->annulIfStanding(new ComprobanteKey(self::VOUCHER_TYPE, $receiptId), $guard);

        Query::execute($con, "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = ?", [$receiptId]);
        Query::execute($con, "UPDATE tesoreciboscaja_det SET estado = 'N' WHERE id_recibos = ?", [$receiptId]);
        Query::execute($con, 'DELETE FROM pptorecibocajappto WHERE idrecibo = ?', [$receiptId]);
    }

    /** The year that is current for a receipt of the date (Y-m-d). */
    public static function fiscalYear(string $date): int
    {
        return (int) substr($date, 0, 4);
    }
}
