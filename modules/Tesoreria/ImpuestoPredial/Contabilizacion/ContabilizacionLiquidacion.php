<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

use App\Http\AmsAnswer;
use App\Http\AmsRequest;
use App\Money\Cents;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\PuenteAms\AsientoContable;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\RegistroContable;
use DateTime;
use InvalidArgumentException;
use mysqli;

/**
 * Accounting for property tax fiscal years whose debt AMS ended without a
 * payment: forgiveness (prescripción, comprobante type 18), exoneration (32)
 * and exemption (exento, 33). Used by api/forgiveness-vouchers.php and
 * api/exemption-vouchers.php and their reversals.
 *
 * The voucher is written and voided through ComprobanteStore, with the AMS
 * user's closed period (UsuarioAms).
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
 * ContabilizacionReciboCaja::summarizeAssessments(); only the `property`,
 * `fire_department` and `environmental` amounts are booked. The message's
 * `amount` is the whole debt, interest included, so it is checked against the
 * details and not against the voucher.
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
 * the current year's), and each call is recorded in RegistroContable, so
 * replays and reversals are idempotent.
 */
final class ContabilizacionLiquidacion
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
     * @return list<array<string, int|bool>>
     *
     * @throws AmountMismatch when the details do not add up to the settlement
     * @throws InvalidPayloadException
     */
    public static function validate(AmsRequest $request, string $consecutiveField): array
    {
        $input = $request->input;

        foreach ([$consecutiveField, 'date', 'assessments'] as $field) {
            if (! isset($input[$field]) || $input[$field] === '') {
                throw new InvalidPayloadException("Falta el campo {$field}.");
            }
        }

        if (self::cadastralCode($input) === '') {
            throw new InvalidPayloadException('Falta el campo cadastral_code.');
        }

        if (! is_numeric($input[$consecutiveField])) {
            throw new InvalidPayloadException("{$consecutiveField} debe ser numérico.");
        }

        $date = DateTime::createFromFormat('Y-m-d', (string) $input['date']);

        if (! $date || $date->format('Y-m-d') !== $input['date']) {
            throw new InvalidPayloadException('date debe ser una fecha AAAA-MM-DD.');
        }

        if (! is_array($input['assessments']) || $input['assessments'] === []) {
            throw new InvalidPayloadException('assessments debe ser una lista no vacía.');
        }

        $years = ContabilizacionReciboCaja::summarizeAssessments($request, $input['assessments'], 'assessment', false);

        // An AMS older than the contract may leave the amount out.
        if ($request->contract > 0 || isset($input['amount'])) {
            $amount = $request->cents($input['amount'] ?? null, 'amount');
            $total = Cents::sum(array_column($years, 'total'));

            if ($total !== $amount) {
                throw new AmountMismatch('Las vigencias (' . Cents::toString($total) . ') no suman el valor del documento (' . Cents::toString($amount) . ').');
            }
        }

        return $years;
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
                'cost_center' => (string) ($row['cc'] ?: ContabilizacionReciboCaja::COST_CENTER),
                'is_debit' => $row['debito'] === 'S',
            ];
        }, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    /**
     * Builds the voucher lines; nothing is written. A concept with an amount
     * but no configured account is refused rather than silently left out.
     *
     * @param array<int, array<string, int|bool>> $years year amounts
     *
     * @return array<int, array{account: string, cost_center: string, description: string, debit: int, credit: int}>
     */
    public static function lines(mysqli $con, int $voucherType, array $years, string $label, string $cadastralCode): array
    {
        $concepts = self::concepts($voucherType);
        $accountsOf = [];
        $lines = [];

        foreach ($years as $year) {
            foreach ($concepts as $amountName => $concept) {
                $amount = $year[$amountName];

                if ($amount === 0) {
                    continue;
                }

                $accounts = $accountsOf[$concept] ??= self::conceptAccounts($con, $concept);

                if ($accounts === []) {
                    throw new MissingAccounts("El concepto contable {$concept} (tipo PR) no tiene cuentas.", ["concepto {$concept}"]);
                }

                $description = strtoupper($label) . ' ' . self::DESCRIPTION_BY_AMOUNT[$amountName]
                    . " COD CAT {$cadastralCode} - {$year['fiscal_year']}";

                foreach ($accounts as $account) {
                    $lines[] = [
                        'account' => $account['account'],
                        'cost_center' => $account['cost_center'],
                        'description' => $description,
                        'debit' => $account['is_debit'] ? $amount : 0,
                        'credit' => $account['is_debit'] ? 0 : $amount,
                    ];
                }
            }
        }

        return $lines;
    }

    /**
     * Books a settlement voucher, the next number of its type, once per AMS
     * document and cycle (RegistroContable). AMS reads its number in
     * `numerotipo`.
     *
     * @throws InvalidPayloadException
     * @throws MissingUser when AMS names nobody
     * @throws InvalidComprobanteWrite when the period is closed to the user
     */
    public static function book(mysqli $con, AmsRequest $request, string $consecutiveField, int $voucherType, string $label): AmsAnswer
    {
        $input = $request->input;
        $document = self::document($input, $consecutiveField, $voucherType);

        return (new RegistroContable($con, $request))->book($document, static function () use ($con, $request, $input, $consecutiveField, $voucherType, $label, $document): AsientoContable {
            $guard = UsuarioAms::guard($con, $input);
            $years = self::validate($request, $consecutiveField);
            $cadastralCode = self::cadastralCode($input);
            $lines = self::lines($con, $voucherType, $years, $label, $cadastralCode);
            if ($lines === []) {
                throw new InvalidPayloadException('Las vigencias no traen predial, sobretasa bomberil ni ambiental que contabilizar.');
            }
            ContabilizacionReciboCaja::assertBalanced($lines);
            $date = (string) $input['date'];
            $guard->assertOpen([$date]);

            return new AsientoContable(
                $lines,
                Cents::sum(array_column($lines, 'debit')),
                $date,
                fn (): array => [
                    'tipo_comp' => $voucherType,
                    'numerotipo' => self::record(
                        $con,
                        $voucherType,
                        $lines,
                        strtoupper($label)." No. {$document->id} COD CAT {$cadastralCode}",
                        $date,
                        self::thirdParty($con, $input),
                        $cadastralCode,
                        $guard,
                    ),
                ],
            );
        });
    }

    /**
     * Voids (estado 0, header and lines, through ComprobanteStore) the voucher
     * booked for an AMS document. Never touches tesoprediosavaluos: AMS owns
     * which years are outstanding.
     *
     * @throws InvalidPayloadException
     * @throws MissingUser when there is a voucher to void and AMS names nobody
     * @throws InvalidComprobanteWrite when the voucher's period is closed to the user
     */
    public static function reverse(mysqli $con, AmsRequest $request, string $consecutiveField, int $voucherType): AmsAnswer
    {
        $document = self::document($request->input, $consecutiveField, $voucherType);

        return AmsAnswer::reversed((new RegistroContable($con, $request))->reverse([$document], static function (DocumentoContable $document, array $reference) use ($con, $request): void {
            $guard = UsuarioAms::guard($con, $request->input);
            foreach ($document->vouchers($reference) as $voucher) {
                (new ComprobanteStore($con))->annulIfStanding($voucher, $guard);
            }
        }));
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidPayloadException
     */
    private static function document(array $input, string $consecutiveField, int $voucherType): DocumentoContable
    {
        if (! is_numeric($input[$consecutiveField] ?? null)) {
            throw new InvalidPayloadException("{$consecutiveField} es obligatorio y debe ser numérico.");
        }

        return DocumentoContable::settlement($voucherType, (int) $input[$consecutiveField], DocumentoContable::cycle($input, 0));
    }

    /**
     * The owner of the property, or the entity itself when AMS knows none.
     *
     * @param  array<string, mixed>  $input
     */
    private static function thirdParty(mysqli $con, array $input): string
    {
        $owner = (string) ($input['owner_identification'] ?? '');

        return $owner !== '' ? $owner : (string) ($con->query("SELECT nit FROM configbasica WHERE estado = 'S' LIMIT 1")->fetch_assoc()['nit'] ?? '');
    }

    /**
     * @param array<int, array{account: string, cost_center: string, description: string, debit: int, credit: int}> $lines
     *
     * @return int the voucher number (`numerotipo`)
     */
    private static function record(mysqli $con, int $voucherType, array $lines, string $concept, string $date, string $thirdParty, string $cadastralCode, WriteGuard $guard): int
    {
        $voucherLines = array_map(
            fn (array $line): ComprobanteLine => ComprobanteLine::ofCents(
                $line['account'],
                $thirdParty,
                $line['cost_center'],
                $line['description'],
                $line['debit'],
                $line['credit'],
                $cadastralCode
            ),
            $lines
        );

        return (new ComprobanteStore($con))
            ->create($voucherType, null, $date, $concept, $voucherLines, CabeceraTotals::Full, $guard)
            ->key->number;
    }
}
