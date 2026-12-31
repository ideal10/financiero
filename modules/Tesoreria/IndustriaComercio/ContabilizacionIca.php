<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IndustriaComercio;

use App\Http\AmsAnswer;
use App\Http\AmsRequest;
use App\Money\Cents;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\PuenteAms\AsientoContable;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\RegistroContable;
use InvalidArgumentException;
use mysqli;

/**
 * Books in Contabilidad what AMS's ICA does, now that AMS owns the
 * declarations (api/ica-tax-posting.php):
 *
 * - `accrual`: a filed declaration, as a type 3 voucher (causación);
 * - `adjustment`: a filed correction, as a type 3 voucher by the difference
 *   against the version it replaces;
 * - `void`: the reversal (type 2003) of the voucher another posting booked, or
 *   the annulment of the cash receipt of a slip, as the desk annuls one;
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
 * The credits are booked whole, and a return never charges less than zero: what
 * they leave over is its balance in favour (line 34, `favor_balance`), so the
 * lines and the rounding add up to `total - favor_balance`. A correction sends
 * the differences of both. Amounts are cents here; the message may carry them
 * too, as only line 38 rounds a return.
 *
 * Idempotent on the document and cycle `posting_key` names (RegistroContable):
 * one already booked answers what it booked. Every voucher passes the closed-period check
 * of the WriteGuard and must balance, or nothing is written.
 */
final readonly class ContabilizacionIca
{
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

    /** The reference of a posting that had nothing to book. */
    private const array NO_VOUCHER = ['tipo_comp' => 0, 'numerotipo' => 0];

    public function __construct(private mysqli $connection, private AmsRequest $request)
    {
    }

    /**
     * Books the posting once, or undoes the one a `void` names.
     *
     * @throws ContabilizacionIcaRefused when the request cannot be booked as it is
     * @throws AmountMismatch when the lines do not add up to the total
     * @throws MissingAccounts when a concept or the rounding has no account
     * @throws InvalidComprobanteWrite when the period is closed for the user
     */
    public function post(): AmsAnswer
    {
        $input = $this->request->input;
        $key = self::text($input, 'posting_key');
        $operation = self::text($input, 'operation');
        if (! in_array($operation, self::OPERATIONS, true)) {
            throw new ContabilizacionIcaRefused('operation debe ser una de: '.implode(', ', self::OPERATIONS).'.');
        }
        $registry = new RegistroContable($this->connection, $this->request);

        if ($operation === 'void') {
            // With no booking to name, AMS leaves it out: the void's own key names the same document and cycle.
            $reverses = $input['reverses_posting_key'] ?? null;
            $document = DocumentoContable::icaPosting(is_string($reverses) && $reverses !== '' ? $reverses : $key);
            $result = $registry->reverse([$document], $this->void(...));

            return AmsAnswer::reversed(isset($result['nothing_to_reverse']) ? $result : [...$result, ...$this->reversalVoucher($document, $result)]);
        }

        return $registry->book(DocumentoContable::icaPosting($key), function () use ($input, $operation): AsientoContable {
            $date = self::date($input);
            $declaration = self::declaration($input);

            return $operation === 'receipt' ? $this->receipt($input, $declaration, $date) : $this->accrual($input, $declaration, $operation, $date);
        });
    }

    /**
     * The voucher lines a declaration or correction books, without writing
     * anything.
     *
     * @param  list<array{code: string, amount: int, label: string}>  $lines
     * @return list<ComprobanteLine>
     *
     * @throws MissingAccounts
     */
    public function accrualLines(array $lines, int $rounding, string $tercero, string $year, string $date): array
    {
        $voucher = [];

        foreach ($lines as $line) {
            if ($line['amount'] === 0) {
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

            $amount = abs($line['amount']);
            $detail = trim("{$line['label']} {$year}");
            $voucher[] = ComprobanteLine::ofCents($debit['cuenta'], $tercero, $debit['cc'], $detail, $amount, 0);
            $voucher[] = ComprobanteLine::ofCents($credit['cuenta'], $tercero, $credit['cc'], $detail, 0, $amount);
        }

        if ($rounding !== 0) {
            $receivable = $this->receivable($date);
            $miles = $this->cuentaRedondeo();
            $amount = abs($rounding);
            [$debit, $credit] = $rounding > 0 ? [$receivable['cuenta'], $miles] : [$miles, $receivable['cuenta']];
            $voucher[] = ComprobanteLine::ofCents($debit, $tercero, $receivable['cc'], 'AJUSTE DE REDONDEO', $amount, 0);
            $voucher[] = ComprobanteLine::ofCents($credit, $tercero, $receivable['cc'], 'AJUSTE DE REDONDEO', 0, $amount);
        }

        return $voucher;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $declaration
     */
    private function accrual(array $input, array $declaration, string $operation, string $date): AsientoContable
    {
        $tercero = self::text($input, 'tercero');
        $lines = self::lines($input);
        $rounding = self::cents($input, 'rounding_adjustment', '0');
        $favor = self::cents($input, 'favor_balance', '0');
        $total = self::cents($input, 'total');

        $sum = Cents::sum(array_column($lines, 'amount')) + $rounding;
        if ($sum !== $total - $favor) {
            throw new AmountMismatch(sprintf(
                'Las líneas y el ajuste al peso suman %s, no el total %s%s.',
                Cents::toString($sum),
                Cents::toString($total),
                $favor === 0 ? '' : ' menos el saldo a favor '.Cents::toString($favor),
            ));
        }

        $year = (string) ($declaration['fiscal_year'] ?? '');
        $voucher = $this->accrualLines($lines, $rounding, $tercero, $year, $date);

        // A correction that changes nothing, or a declaration with nothing to charge, books no voucher.
        if ($voucher === []) {
            return new AsientoContable([], 0, $date, fn (): array => self::NO_VOUCHER);
        }

        $concept = sprintf('Declaración de industria y comercio n.° %s, versión %s, año %s', $declaration['number'] ?? '', $declaration['version'] ?? 1, $year);
        if ($operation === 'adjustment') {
            $concept .= ', corrige la n.° '.($input['replaces_number'] ?? '');
        }

        $guard = $this->guard();
        $guard->assertOpen([$date]);

        return new AsientoContable(self::entries($voucher), $total, $date, function () use ($date, $concept, $voucher, $guard): array {
            $saved = (new ComprobanteStore($this->connection))->create(self::TIPO_CAUSACION, null, $date, mb_substr($concept, 0, 500), $voucher, CabeceraTotals::DebitCredit, $guard);

            return ['tipo_comp' => $saved->key->type, 'numerotipo' => $saved->key->number];
        });
    }

    /**
     * Reverses the voucher of a posting, unless staff already annulled or
     * reversed it. A slip's is of its cash receipt, which is annulled whole:
     * offset by a reversal voucher only, it would stay in the budget and in
     * what the cash desk collected.
     *
     * @param  array<string, mixed>  $reference
     */
    private function void(DocumentoContable $document, array $reference): void
    {
        $input = $this->request->input;
        $date = self::date($input);
        $declaration = self::declaration($input);
        $store = new ComprobanteStore($this->connection);
        $reason = is_scalar($input['reason'] ?? null) ? trim((string) $input['reason']) : '';
        $concept = sprintf('Anulación de la declaración de industria y comercio n.° %s, versión %s%s', $declaration['number'] ?? '', $declaration['version'] ?? 1, $reason === '' ? '' : ": {$reason}");

        foreach ($document->vouchers($reference) as $voucher) {
            if ($voucher->type === self::TIPO_RECIBO_CAJA) {
                ContabilizacionReciboCaja::voidReceipt($this->connection, $voucher->number, $this->guard());
            } elseif ($store->reader()->stands($voucher)) {
                $store->addReversal($voucher, $date, mb_substr($concept, 0, 500), CabeceraTotals::DebitCredit, $this->guard());
            }
        }
    }

    /**
     * The voucher that reverses a posting's: none when there was nothing to
     * reverse, staff annulled the original or it was of a cash receipt, which
     * is annulled itself.
     *
     * @param  array<string, mixed>  $reference
     * @return array{tipo_comp: int, numerotipo: int}
     */
    private function reversalVoucher(DocumentoContable $document, array $reference): array
    {
        $reversal = ($document->vouchers($reference)[0] ?? null)?->reversal();

        return $reversal !== null && (new ComprobanteReader($this->connection))->activeHeaderExists($reversal)
            ? ['tipo_comp' => $reversal->type, 'numerotipo' => $reversal->number]
            : self::NO_VOUCHER;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $declaration
     */
    private function receipt(array $input, array $declaration, string $date): AsientoContable
    {
        require_once dirname(__DIR__, 3).'/Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

        $tercero = self::text($input, 'tercero');
        $bank = self::text($input, 'debit_account');
        $incomeCode = is_scalar($declaration['income_code'] ?? null) && trim((string) $declaration['income_code']) !== '' ? trim((string) $declaration['income_code']) : throw new ContabilizacionIcaRefused('Falta el campo declaration.income_code.');
        $slip = is_array($input['slip'] ?? null) && is_numeric($input['slip']['number'] ?? null) ? (int) $input['slip']['number'] : throw new ContabilizacionIcaRefused('Falta el campo slip.number.');
        $lines = self::lines($input);
        $total = $this->receiptTotal($lines);
        $year = (string) ($declaration['fiscal_year'] ?? '');
        $vigencia = (int) substr($date, 0, 4);

        $voucher = [];
        $components = array_fill_keys(array_values(self::PRESUPUESTO), 0);
        foreach ($lines as $line) {
            if ($line['amount'] < 0) {
                throw new ContabilizacionIcaRefused("Un recibo no lleva valores negativos: concepto {$line['code']}.");
            }
            if ($line['amount'] === 0) {
                continue;
            }

            $accounts = $this->accounts($line['code'], $date);
            $account = $accounts['S'] ?? $accounts['N'];
            $amount = $line['amount'];
            $detail = trim("{$line['label']} {$year}");
            $voucher[] = ComprobanteLine::ofCents($account['cuenta'], $tercero, $account['cc'], $detail, 0, $amount);
            $voucher[] = ComprobanteLine::ofCents($bank, $tercero, $account['cc'], "{$detail} banco", $amount, 0);

            if (isset(self::PRESUPUESTO[$line['code']])) {
                $components[self::PRESUPUESTO[$line['code']]] += $amount;
            }
        }

        if ($voucher === []) {
            throw new ContabilizacionIcaRefused('El recibo no tiene valores que contabilizar.');
        }

        $concept = mb_substr(sprintf('Recibo de industria y comercio n.° %d, declaración n.° %s, año %s', $slip, $declaration['number'] ?? '', $year), 0, 100);

        $budget = \ica_construir_presupuesto($this->connection, $incomeCode, array_map(static fn (int $cents): float => $cents / 100, $components), $vigencia);
        $guard = $this->guard();
        $guard->assertOpen([$date]);

        $value = Cents::toString($total);

        return new AsientoContable(self::entries($voucher), $total, $date, function () use ($date, $vigencia, $slip, $bank, $value, $concept, $voucher, $budget, $incomeCode, $guard): array {
            Query::execute(
                $this->connection,
                "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov)
                 VALUES (0, ?, ?, ?, 'banco', '', ?, ?, 'S', ?, ?, 'AMS', '')",
                [$date, $vigencia, $slip, $bank, $value, self::TIPO_RECIBO_ICA, $concept],
            );
            $receiptId = (int) $this->connection->insert_id;

            $saved = (new ComprobanteStore($this->connection))->create(self::TIPO_RECIBO_CAJA, $receiptId, $date, $concept, $voucher, CabeceraTotals::DebitCredit, $guard);
            Query::execute($this->connection, 'UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recibos = ?', [$saved->headerId, $receiptId]);

            foreach ($budget as $line) {
                Query::execute(
                    $this->connection,
                    "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, seccion_presupuestal, medio_pago, vigencia_gasto)
                     VALUES (?, ?, ?, ?, 'N', ?, ?, ?, 'CSF', '1')",
                    [$line['cuenta'], $receiptId, $line['valor'], $line['vigencia'], $line['ingreso'], $line['fuente'], $line['seccion']],
                );
            }
            Query::execute($this->connection, "INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (?, ?, ?, 'S')", [$receiptId, $incomeCode, $value]);

            return ['tipo_comp' => self::TIPO_RECIBO_CAJA, 'numerotipo' => $receiptId];
        });
    }

    /**
     * What the slip collected, which its lines add up to: they are all booked,
     * each against the bank, so nothing may be left for a rounding.
     *
     * @param  list<array{code: string, amount: int, label: string}>  $lines
     *
     * @throws AmountMismatch
     */
    private function receiptTotal(array $lines): int
    {
        $input = $this->request->input;
        $sum = Cents::sum(array_column($lines, 'amount'));
        // An AMS older than the contract sends none.
        $total = self::cents($input, 'total', $this->request->contract === 0 ? Cents::toString($sum) : null);
        $rounding = self::cents($input, 'rounding_adjustment', '0');

        if ($sum !== $total || $rounding !== 0) {
            throw new AmountMismatch($rounding !== 0
                ? 'Un recibo no lleva ajuste al peso: '.Cents::toString($rounding).'.'
                : 'Las líneas suman '.Cents::toString($sum).', no el total del recibo '.Cents::toString($total).'.');
        }

        return $total;
    }

    /** For the user AMS names, or for any when AMS books it by itself. */
    private function guard(): WriteGuard
    {
        $input = $this->request->input;
        // AMS sends it empty when it books by itself.
        if (trim((string) ($input[UsuarioAms::FIELD] ?? '')) === '') {
            unset($input[UsuarioAms::FIELD]);
        }

        return UsuarioAms::guardOrAnyUser($this->connection, $input);
    }

    /**
     * @param  list<ComprobanteLine>  $voucher
     * @return list<array{account: string, debit: int, credit: int}>
     */
    private static function entries(array $voucher): array
    {
        return array_map(fn (ComprobanteLine $line): array => ['account' => $line->account, 'debit' => Cents::fromString($line->debit), 'credit' => Cents::fromString($line->credit)], $voucher);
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

    /**
     * @param  array<string, mixed>  $input
     * @return list<array{code: string, amount: int, label: string}>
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
            $lines[] = ['code' => $code, 'amount' => self::cents($line, 'amount', name: "El valor de la línea {$code}"), 'label' => $label];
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
     * @param  string|null  $default  null when the field must come
     * @param  string|null  $name  how the amount is named to staff, when it is not the field
     */
    private static function cents(array $input, string $field, ?string $default = null, ?string $name = null): int
    {
        $value = $input[$field] ?? $default;

        try {
            return Cents::fromString(is_string($value) || is_int($value) || is_float($value) ? (string) $value : '');
        } catch (InvalidArgumentException) {
            throw new ContabilizacionIcaRefused(($name ?? $field).' debe ser un número con dos decimales a lo sumo.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function declaration(array $input): array
    {
        return is_array($input['declaration'] ?? null) ? $input['declaration'] : throw new ContabilizacionIcaRefused('Falta el campo declaration.');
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
