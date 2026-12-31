<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IndustriaComercio;

use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use mysqli;
use mysqli_sql_exception;
use Throwable;

/**
 * Books in Contabilidad what AMS's ICA does, now that AMS owns the
 * declarations (api/ica-tax-posting.php):
 *
 * - `accrual`: a filed declaration, as a type 3 voucher (causación);
 * - `adjustment`: a filed correction, as a type 3 voucher by the difference
 *   against the version it replaces;
 * - `void`: the reversal (type 2003) of the voucher another posting booked;
 * - `receipt`: a paid AMS payment slip, as an ICA cash receipt
 *   (`tesoreciboscaja` tipo 2, type 5 voucher, budget lines).
 *
 * Amounts come per Financiero concept code (`conceptoscontables_det`, modulo
 * 4, tipo C), signed. A concept with a debit and a credit account books a
 * positive amount debit/credit and a negative one the other way round. A
 * concept with one account only (withholdings P11, advances, discounts) is
 * paired with the receivable of concept 04: a negative amount debits its
 * account and credits that receivable, as the clerk screen books
 * withholdings and discounts. Line 38's rounding goes between that
 * receivable and `CUENTA_MILES`. These rules are a first proposal: an
 * accountant must approve worked examples before go-live (plan section 4).
 *
 * Idempotent on `posting_key` (table `ams_ica_tax_postings`): a key already
 * booked answers what it booked. Every voucher passes the closed-period check
 * of the WriteGuard and must balance, or nothing is written.
 */
final readonly class ContabilizacionIca
{
    public const string TABLE = 'ams_ica_tax_postings';

    public const int TIPO_CAUSACION = 3;

    public const int TIPO_RECIBO_CAJA = 5;

    /** `tesoreciboscaja.tipo` of an ICA receipt. */
    public const string TIPO_RECIBO_ICA = '2';

    /** The concept whose receivable account pairs with single-account concepts and the rounding. */
    public const string CONCEPTO_CONTRAPARTIDA = '04';

    public const array OPERATIONS = ['accrual', 'adjustment', 'void', 'receipt'];

    /** Concept codes as the budget split (ica_construir_presupuesto) names them. */
    private const array PRESUPUESTO = [
        '00' => 'sanciones', '04' => 'ica', '05' => 'avisos', '06' => 'bomberil',
        'P04' => 'intereses_bomberil', 'P16' => 'intereses_ica', 'P17' => 'intereses_avisos',
    ];

    private const int DUPLICATE_KEY = 1062;

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * Books the posting once. Returns the endpoint's response body.
     *
     * @param  array<string, mixed>  $input  the request body
     * @return array<string, bool|int>
     *
     * @throws ContabilizacionIcaRefused when the request cannot be booked as it is
     * @throws AmountMismatch when the lines and the rounding do not add up to the total
     * @throws MissingAccounts when a concept or the rounding has no account
     * @throws InvalidComprobanteWrite when the period is closed for the user
     */
    public function post(array $input, WriteGuard $guard): array
    {
        $key = self::text($input, 'posting_key');
        $operation = self::text($input, 'operation');
        if (! in_array($operation, self::OPERATIONS, true)) {
            throw new ContabilizacionIcaRefused('operation debe ser una de: '.implode(', ', self::OPERATIONS).'.');
        }
        $date = self::date($input);
        $declaration = is_array($input['declaration'] ?? null) ? $input['declaration'] : throw new ContabilizacionIcaRefused('Falta el campo declaration.');

        $this->createTable();
        $isKnown = $this->find($key) !== null;

        $this->connection->begin_transaction();
        try {
            // Only a row that exists is locked: locking the gap of a missing one would deadlock two first postings.
            $booked = $isKnown ? $this->find($key, lock: true) : null;
            if ($booked !== null) {
                $this->connection->commit();

                return ['ok' => true, 'already_processed' => true, 'tipo_comp' => (int) $booked['tipo_comp'], 'numerotipo' => (int) $booked['numerotipo']];
            }

            $result = match ($operation) {
                'void' => $this->void($input, $declaration, $date, $guard),
                'receipt' => $this->receipt($input, $declaration, $date, $guard),
                default => $this->accrual($input, $declaration, $operation, $date, $guard),
            };

            if (isset($result['nothing_to_reverse']) || isset($result['already_reversed'])) {
                $this->connection->commit();

                return ['ok' => true, ...$result];
            }

            Query::execute(
                $this->connection,
                'INSERT INTO '.self::TABLE.' (posting_key, operation, tipo_comp, numerotipo, created_at) VALUES (?, ?, ?, ?, NOW())',
                [$key, $operation, $result['tipo_comp'], $result['numerotipo']],
            );
            $this->connection->commit();

            return ['ok' => true, 'already_processed' => false, ...$result];
        } catch (Throwable $e) {
            $this->connection->rollback();

            // Two requests for the same posting raced; the other one booked it.
            if ($e instanceof mysqli_sql_exception && $e->getCode() === self::DUPLICATE_KEY && ($booked = $this->find($key)) !== null) {
                return ['ok' => true, 'already_processed' => true, 'tipo_comp' => (int) $booked['tipo_comp'], 'numerotipo' => (int) $booked['numerotipo']];
            }

            throw $e;
        }
    }

    /**
     * The voucher lines a declaration or correction books, without writing
     * anything.
     *
     * @param  list<array{code: string, amount: float, label: string}>  $lines
     * @return list<ComprobanteLine>
     *
     * @throws MissingAccounts
     */
    public function accrualLines(array $lines, float $rounding, string $tercero, string $year, string $date): array
    {
        $voucher = [];

        foreach ($lines as $line) {
            if (abs($line['amount']) < 0.005) {
                continue;
            }

            $accounts = $this->accounts($line['code'], $date);
            if ($accounts['S'] !== null && $accounts['N'] !== null) {
                [$debit, $credit] = $line['amount'] > 0 ? [$accounts['S'], $accounts['N']] : [$accounts['N'], $accounts['S']];
            } else {
                $single = $accounts['S'] ?? $accounts['N'];
                $receivable = $this->receivable($date);
                [$debit, $credit] = $line['amount'] < 0 ? [$single, $receivable] : [$receivable, $single];
            }

            $amount = round(abs($line['amount']), 2);
            $detail = trim("{$line['label']} {$year}");
            $voucher[] = self::line($debit['cuenta'], $tercero, $debit['cc'], $detail, $amount, 0.0);
            $voucher[] = self::line($credit['cuenta'], $tercero, $credit['cc'], $detail, 0.0, $amount);
        }

        if (abs($rounding) >= 0.005) {
            $receivable = $this->receivable($date);
            $miles = $this->cuentaRedondeo();
            $amount = round(abs($rounding), 2);
            [$debit, $credit] = $rounding > 0 ? [$receivable['cuenta'], $miles] : [$miles, $receivable['cuenta']];
            $voucher[] = self::line($debit, $tercero, $receivable['cc'], 'AJUSTE DE REDONDEO', $amount, 0.0);
            $voucher[] = self::line($credit, $tercero, $receivable['cc'], 'AJUSTE DE REDONDEO', 0.0, $amount);
        }

        return $voucher;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $declaration
     * @return array{tipo_comp: int, numerotipo: int}
     */
    private function accrual(array $input, array $declaration, string $operation, string $date, WriteGuard $guard): array
    {
        $tercero = self::text($input, 'tercero');
        $lines = self::lines($input);
        $rounding = self::number($input, 'rounding_adjustment', 0.0);
        $total = self::number($input, 'total');

        $sum = round(array_sum(array_column($lines, 'amount')) + $rounding, 2);
        if (abs($sum - round($total, 2)) >= 0.005) {
            throw new AmountMismatch(sprintf('Las líneas y el ajuste al peso suman %.2f, no el total %.2f.', $sum, $total));
        }

        $year = (string) ($declaration['fiscal_year'] ?? '');
        $voucher = $this->accrualLines($lines, $rounding, $tercero, $year, $date);

        // A correction that changes nothing, or a declaration with nothing to charge, books no voucher.
        if ($voucher === []) {
            return ['tipo_comp' => 0, 'numerotipo' => 0];
        }

        $concept = sprintf('Declaración de industria y comercio n.° %s, versión %s, año %s', $declaration['number'] ?? '', $declaration['version'] ?? 1, $year);
        if ($operation === 'adjustment') {
            $concept .= ', corrige la n.° '.($input['replaces_number'] ?? '');
        }

        $saved = (new ComprobanteStore($this->connection))->create(self::TIPO_CAUSACION, null, $date, mb_substr($concept, 0, 500), $voucher, CabeceraTotals::DebitCredit, $guard);

        return ['tipo_comp' => $saved->key->type, 'numerotipo' => $saved->key->number];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $declaration
     * @return array<string, bool|int>
     */
    private function void(array $input, array $declaration, string $date, WriteGuard $guard): array
    {
        $reverses = $input['reverses_posting_key'] ?? null;
        $original = is_string($reverses) && $reverses !== '' ? $this->find($reverses, lock: true) : null;

        if ($original === null) {
            return ['nothing_to_reverse' => true];
        }
        if ($original['reversed_at'] !== null) {
            return ['already_reversed' => true];
        }

        $result = ['tipo_comp' => 0, 'numerotipo' => 0];
        if ((int) $original['tipo_comp'] > 0) {
            $reason = is_scalar($input['reason'] ?? null) ? trim((string) $input['reason']) : '';
            $concept = sprintf('Anulación de la declaración de industria y comercio n.° %s, versión %s%s', $declaration['number'] ?? '', $declaration['version'] ?? 1, $reason === '' ? '' : ": {$reason}");
            $saved = (new ComprobanteStore($this->connection))->addReversal(
                new ComprobanteKey((int) $original['tipo_comp'], (int) $original['numerotipo']),
                $date,
                mb_substr($concept, 0, 500),
                CabeceraTotals::DebitCredit,
                $guard,
            );
            $result = ['tipo_comp' => $saved->key->type, 'numerotipo' => $saved->key->number];
        }

        Query::execute($this->connection, 'UPDATE '.self::TABLE.' SET reversed_at = NOW() WHERE posting_key = ?', [(string) $original['posting_key']]);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $declaration
     * @return array{tipo_comp: int, numerotipo: int}
     */
    private function receipt(array $input, array $declaration, string $date, WriteGuard $guard): array
    {
        require_once dirname(__DIR__, 3).'/Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

        $tercero = self::text($input, 'tercero');
        $bank = self::text($input, 'debit_account');
        $incomeCode = is_scalar($declaration['income_code'] ?? null) && trim((string) $declaration['income_code']) !== '' ? trim((string) $declaration['income_code']) : throw new ContabilizacionIcaRefused('Falta el campo declaration.income_code.');
        $slip = is_array($input['slip'] ?? null) && is_numeric($input['slip']['number'] ?? null) ? (int) $input['slip']['number'] : throw new ContabilizacionIcaRefused('Falta el campo slip.number.');
        $lines = self::lines($input);
        $year = (string) ($declaration['fiscal_year'] ?? '');
        $vigencia = (int) substr($date, 0, 4);

        $voucher = [];
        $components = array_fill_keys(array_values(self::PRESUPUESTO), 0.0);
        foreach ($lines as $line) {
            if ($line['amount'] < -0.005) {
                throw new ContabilizacionIcaRefused("Un recibo no lleva valores negativos: concepto {$line['code']}.");
            }
            if ($line['amount'] < 0.005) {
                continue;
            }

            $accounts = $this->accounts($line['code'], $date);
            $account = $accounts['S'] ?? $accounts['N'];
            $amount = round($line['amount'], 2);
            $detail = trim("{$line['label']} {$year}");
            $voucher[] = self::line($account['cuenta'], $tercero, $account['cc'], $detail, 0.0, $amount);
            $voucher[] = self::line($bank, $tercero, $account['cc'], "{$detail} banco", $amount, 0.0);

            if (isset(self::PRESUPUESTO[$line['code']])) {
                $components[self::PRESUPUESTO[$line['code']]] += $amount;
            }
        }

        if ($voucher === []) {
            throw new ContabilizacionIcaRefused('El recibo no tiene valores que contabilizar.');
        }

        $total = round(array_sum(array_column($lines, 'amount')), 2);
        $concept = mb_substr(sprintf('Recibo de industria y comercio n.° %d, declaración n.° %s, año %s', $slip, $declaration['number'] ?? '', $year), 0, 100);

        Query::execute(
            $this->connection,
            "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov)
             VALUES (0, ?, ?, ?, 'banco', '', ?, ?, 'S', ?, ?, 'AMS', '')",
            [$date, $vigencia, $slip, $bank, $total, self::TIPO_RECIBO_ICA, $concept],
        );
        $receiptId = (int) $this->connection->insert_id;

        $saved = (new ComprobanteStore($this->connection))->create(self::TIPO_RECIBO_CAJA, $receiptId, $date, $concept, $voucher, CabeceraTotals::DebitCredit, $guard);
        Query::execute($this->connection, 'UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recibos = ?', [$saved->headerId, $receiptId]);

        foreach (\ica_construir_presupuesto($this->connection, $incomeCode, $components, $vigencia) as $budget) {
            Query::execute(
                $this->connection,
                "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, seccion_presupuestal, medio_pago, vigencia_gasto)
                 VALUES (?, ?, ?, ?, 'N', ?, ?, ?, 'CSF', '1')",
                [$budget['cuenta'], $receiptId, $budget['valor'], $budget['vigencia'], $budget['ingreso'], $budget['fuente'], $budget['seccion']],
            );
        }
        Query::execute($this->connection, "INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (?, ?, ?, 'S')", [$receiptId, $incomeCode, $total]);

        return ['tipo_comp' => self::TIPO_RECIBO_CAJA, 'numerotipo' => $receiptId];
    }

    /**
     * A voucher line with its amounts as exact decimal text: going through
     * ComprobanteLine::of() would format them with number_format(…, 10),
     * which writes 665000 as 665000.0000000001.
     */
    private static function line(string $account, string $thirdParty, string $costCenter, string $detail, float $debit, float $credit): ComprobanteLine
    {
        return new ComprobanteLine($account, $thirdParty, $costCenter, $detail, sprintf('%.2F', $debit), sprintf('%.2F', $credit));
    }

    /**
     * The debit ('S') and credit ('N') account of a concept on the date: the
     * first of each, of its latest configuration up to the date.
     *
     * @return array{S: array{cuenta: string, cc: string}|null, N: array{cuenta: string, cc: string}|null}
     *
     * @throws ContabilizacionIcaRefused when it has none
     */
    private function accounts(string $concept, string $date): array
    {
        $rows = Query::select(
            $this->connection,
            "SELECT cuenta, cc, debito FROM conceptoscontables_det
              WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C' AND tipocuenta = 'N'
                AND fechainicial = (
                    SELECT MAX(fechainicial) FROM conceptoscontables_det
                     WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C' AND tipocuenta = 'N' AND fechainicial <= ?
                )
              ORDER BY id_det",
            [$concept, $concept, $date],
        );

        $accounts = ['S' => null, 'N' => null];
        foreach ($rows as $row) {
            $flag = $row['debito'] === 'S' ? 'S' : 'N';
            $accounts[$flag] ??= ['cuenta' => (string) $row['cuenta'], 'cc' => (string) $row['cc']];
        }

        if ($accounts['S'] === null && $accounts['N'] === null) {
            throw new MissingAccounts("El concepto contable {$concept} (módulo 4) no tiene cuentas al {$date}.", ["concepto {$concept}"]);
        }

        return $accounts;
    }

    /**
     * @return array{cuenta: string, cc: string}
     */
    private function receivable(string $date): array
    {
        return $this->accounts(self::CONCEPTO_CONTRAPARTIDA, $date)['S']
            ?? throw new MissingAccounts('El concepto contable '.self::CONCEPTO_CONTRAPARTIDA." (módulo 4) no tiene cuenta débito al {$date}.", ['concepto '.self::CONCEPTO_CONTRAPARTIDA]);
    }

    private function cuentaRedondeo(): string
    {
        $account = Query::select($this->connection, "SELECT valor_inicial FROM dominios WHERE nombre_dominio = 'CUENTA_MILES' LIMIT 1")[0]['valor_inicial'] ?? '';

        return (string) $account !== '' ? (string) $account : throw new MissingAccounts('Falta el dominio CUENTA_MILES para el ajuste de redondeo.', ['CUENTA_MILES']);
    }

    private function createTable(): void
    {
        Query::execute(
            $this->connection,
            'CREATE TABLE IF NOT EXISTS '.self::TABLE.' (
                posting_key VARCHAR(191) NOT NULL PRIMARY KEY, operation VARCHAR(20) NOT NULL,
                tipo_comp INT NOT NULL, numerotipo INT NOT NULL, created_at DATETIME NOT NULL, reversed_at DATETIME NULL
            )',
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function find(string $key, bool $lock = false): ?array
    {
        return Query::select($this->connection, 'SELECT * FROM '.self::TABLE.' WHERE posting_key = ?'.($lock ? ' FOR UPDATE' : ''), [$key])[0] ?? null;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<array{code: string, amount: float, label: string}>
     */
    private static function lines(array $input): array
    {
        if (! is_array($input['lines'] ?? null) || ! array_is_list($input['lines'])) {
            throw new ContabilizacionIcaRefused('Falta el campo lines.');
        }

        $lines = [];
        foreach ($input['lines'] as $line) {
            $label = is_array($line) && is_scalar($line['label'] ?? null) ? trim((string) $line['label']) : '';
            $code = is_array($line) && is_scalar($line['code'] ?? null) ? trim((string) $line['code']) : '';
            if ($code === '') {
                throw new ContabilizacionIcaRefused("La línea «{$label}» no tiene concepto contable de Financiero.");
            }
            if (! is_numeric($line['amount'] ?? null)) {
                throw new ContabilizacionIcaRefused("La línea {$code} no tiene un valor numérico.");
            }
            $lines[] = ['code' => $code, 'amount' => (float) $line['amount'], 'label' => $label];
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function text(array $input, string $field): string
    {
        $value = $input[$field] ?? null;
        if (! is_scalar($value) || trim((string) $value) === '') {
            throw new ContabilizacionIcaRefused("Falta el campo {$field}.");
        }

        return trim((string) $value);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function number(array $input, string $field, ?float $default = null): float
    {
        $value = $input[$field] ?? $default;
        if (! is_numeric($value)) {
            throw new ContabilizacionIcaRefused("{$field} debe ser un número.");
        }

        return (float) $value;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function date(array $input): string
    {
        $date = self::text($input, 'date');
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new ContabilizacionIcaRefused('date debe ser AAAA-MM-DD.');
        }

        return $date;
    }
}
