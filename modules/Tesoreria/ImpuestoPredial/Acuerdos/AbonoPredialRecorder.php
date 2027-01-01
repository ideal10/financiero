<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use AMS\BridgeClient;
use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Database\MissingColumns;
use App\Money\Cents;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ParametrosContables;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use Modules\Tesoreria\ReciboCaja\PagoRecibo;
use mysqli;
use Throwable;

/**
 * Saves and reverses the payments ("abonos") to the property tax agreements
 * made here, for tesoreria/predial_abonos/crear.
 *
 * The money enters the bridge account (voucher type 34, with the payment's
 * number). The fiscal years it brings to fully paid leave that account with
 * one cash receipt (type 5), which pays the AMS invoice of those years
 * (FacturaVigenciasSaldadas). That invoice is asked for first and its amounts
 * are the ones booked. Everything here is then saved in one transaction, with
 * what AMS has to know of the receipt in the outbox, and sent after the commit.
 *
 * Saving the same payment twice (its key) gives the first one back.
 *
 * Only the newest payment of an agreement is reversed: each settles years with
 * what the ones before it left. A reversal leaves the vouchers as they were and books their opposite: type
 * 2034 with the reversal's number, and type 2005 with the receipt's.
 */
final readonly class AbonoPredialRecorder
{
    /** `tesoabono.clave`: the key of the screen. The migration adds it too. */
    public const array COLUMNS = ['clave' => 'VARCHAR(36) NULL'];

    /** `tesoabono.tipomovimiento` of a payment and of its reversal. */
    private const string PAYMENT = '201';

    private const string REVERSAL = '401';

    private FacturaVigenciasSaldadas $invoices;

    private AvisoReciboCaja $notices;

    private NumeracionAbonos $numbers;

    private CopiaLiquidacion $copy;

    private ComprobanteStore $vouchers;

    public function __construct(private mysqli $connection, BridgeClient $ams = new BridgeClient(), EstadosCuentaAms $statements = new EstadosCuentaAms())
    {
        $this->invoices = new FacturaVigenciasSaldadas($connection, $ams, $statements);
        $this->notices = new AvisoReciboCaja($connection, $ams);
        $this->numbers = new NumeracionAbonos($connection);
        $this->copy = new CopiaLiquidacion($connection);
        $this->vouchers = new ComprobanteStore($connection);
    }

    /**
     * @param  string  $user  the document of who saves it (`cedulausu`), for the closed period
     * @param  string  $userNick  the one the receipt shows (`nickusu`)
     *
     * @throws InvalidAbono when nothing was saved
     */
    public function record(AbonoPredial $payment, string $user, string $userNick, AuditContext $audit): AbonoGuardado
    {
        $this->ensureSchema();
        $saved = $this->stored($payment);
        if ($saved !== null) {
            return $this->told($saved);
        }

        $guard = $this->openGuard($user, $payment->date, $audit);
        $agreement = AcuerdoPredial::read($this->connection, $payment->agreement);
        $years = $agreement->settledBy($payment->amount);
        $concept = self::receiptConcept($years);
        $parameters = $this->parameters();
        $account = $this->debitAccount($payment, $parameters);

        $invoice = null;
        if ($years !== []) {
            $assessments = $this->invoices->assessments($agreement, $years);
            if (! $this->invoices->arm($payment->key, $user)) {
                $saved = $this->stored($payment);
                if ($saved !== null) {
                    return $this->told($saved);
                }
                // It may still be waiting for AMS, which refuses the years until it has it.
                $this->invoices->discard($payment->key);

                throw self::tooLate();
            }
            try {
                $invoice = $this->invoices->create($payment->key, $agreement, $assessments, $concept, self::today($audit));
            } catch (InvalidAbono $e) {
                if ($e->isKeySpent) {
                    $this->invoices->discard($payment->key);
                }

                throw $e;
            }
        }

        $this->connection->begin_transaction();
        try {
            $saved = $this->save($payment, $years, $invoice, $concept, $account, $parameters->bridgeAccount, $guard, $user, $userNick, $audit);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();
            if ($invoice !== null) {
                $this->invoices->discard($payment->key);
            }

            throw new InvalidAbono('No se guardó el abono: '.self::reason($e), true, $e);
        }

        return $this->told($saved);
    }

    /**
     * @param  string  $date  of the reversal, Y-m-d
     *
     * @throws InvalidAbono when nothing was reversed
     */
    public function reverse(int $number, string $description, string $date, string $user, AuditContext $audit): AbonoGuardado
    {
        $this->ensureSchema();
        $guard = $this->openGuard($user, $date, $audit);
        $payment = $this->active($number);
        $document = $payment['years'] === [] ? null : $this->invoices->check($payment['invoice'], $payment['cadastral_code'], array_keys($payment['years']));

        $invoiceNotice = null;
        $this->connection->begin_transaction();
        try {
            $reversal = $this->numbers->next();
            $payment = $this->active($number, lock: true);
            $this->saveReversal($number, $reversal, $payment, $description, $date, $guard, $user, self::today($audit));
            if ($document !== null) {
                $this->copy->mark($payment['invoice'], 'N');
                if ($payment['receipt'] > 0) {
                    $this->notices->annulled($payment['receipt'], $document['type'], $payment['invoice'], self::today($audit), $user);
                }
                if ($document['state'] !== DocumentoPredial::ANNULLED) {
                    $invoiceNotice = $this->invoices->annul($document['type'], $payment['invoice'], $user);
                }
            }
            (new AuditLog($this->connection))->record(AbonoPredialAudit::reversed($audit, $number, $reversal, $date, $description, $payment));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw new InvalidAbono('No se reversó el abono: '.self::reason($e), previous: $e);
        }

        if ($document === null) {
            return new AbonoGuardado($reversal, '');
        }
        $notices = [
            $this->notices->tellAnnulled($payment['receipt'], $document['type'], $payment['invoice']),
            $invoiceNotice === null ? '' : $this->invoices->notice($invoiceNotice),
        ];

        return new AbonoGuardado($reversal, implode('; ', array_unique(array_filter($notices))));
    }

    /**
     * What a screen asks for before a transaction: DDL would end it.
     */
    private function ensureSchema(): void
    {
        MissingColumns::add($this->connection, 'tesoabono', self::COLUMNS);
        OrigenRecibo::ensureColumns($this->connection);
        $this->copy->ensureColumns();
        $this->notices->ensureTable();
    }

    /**
     * Everything that is held goes first, and then what is read is what the
     * one before left.
     *
     * @param  list<int>  $years  the ones the invoice was asked for
     * @return array{number: int, receipt: int, invoice: int}
     */
    private function save(AbonoPredial $payment, array $years, ?DocumentoPredial $invoice, string $receiptConcept, string $account, string $bridgeAccount, WriteGuard $guard, string $user, string $userNick, AuditContext $audit): array
    {
        $number = $this->numbers->next();
        $isKept = $invoice === null || $this->invoices->keep($payment->key);
        $agreement = AcuerdoPredial::read($this->connection, $payment->agreement, lock: true);
        if ($invoice !== null) {
            $this->copy->lock($invoice->consecutive);
        }

        $saved = $this->stored($payment);
        if ($saved !== null) {
            return $saved;
        }
        if (! $isKept) {
            throw self::tooLate();
        }
        if ($agreement->settledBy($payment->amount) !== $years) {
            throw new InvalidAbono('El acuerdo recibió otro abono mientras se guardaba este. Recargue la pantalla y revíselo.');
        }
        if ($invoice !== null && $this->copy->isCollected($invoice->consecutive)) {
            throw new InvalidAbono("La liquidación {$invoice->consecutive} de las vigencias que salda ya se recaudó en otro recibo de caja.");
        }

        $receipt = $invoice === null ? 0 : $this->saveReceipt($number, $agreement, $invoice, $receiptConcept, $payment, $account, $bridgeAccount, $guard, $user, $userNick, $audit);
        $this->insertPayment([
            'id_abono' => $number,
            'idacuerdo' => $agreement->id,
            'fecha' => $payment->date,
            'tercero' => $agreement->payer,
            'valortotal' => Cents::toString($payment->amount),
            'concepto' => $payment->concept,
            'tipomovimiento' => self::PAYMENT,
            'cierre' => $invoice->consecutive ?? 0,
            'recaudado' => self::collectedIn($payment),
            'cuentabanco' => $account,
            'usuario' => $user,
            'recibo' => $receipt,
            'clave' => $payment->key,
        ]);
        foreach ($invoice->years ?? [] as $year) {
            $this->insertYear($number, (string) $year['fiscal_year'], $agreement->cadastralCode, Cents::toString((int) $year['total']), self::PAYMENT);
        }
        $this->settleYears($agreement->id, $agreement->cadastralCode, $years, isPaid: true);

        $this->vouchers->create(AbonoAcuerdoService::VOUCHER_TYPE, $number, $payment->date, $payment->concept, [
            ComprobanteLine::ofCents($account, $agreement->payer, ContabilizacionReciboCaja::COST_CENTER, $payment->concept, $payment->amount, 0),
            ComprobanteLine::ofCents($bridgeAccount, $agreement->payer, ContabilizacionReciboCaja::COST_CENTER, $payment->concept, 0, $payment->amount),
        ], CabeceraTotals::Full, $guard);
        (new AuditLog($this->connection))->record(AbonoPredialAudit::created($audit, $number, $payment, $agreement, $account, $invoice, $receipt));

        return ['number' => $number, 'receipt' => $receipt, 'invoice' => $invoice->consecutive ?? 0];
    }

    /**
     * The receipt of the fiscal years the payment settles, of today: they
     * leave the bridge account. Its notice for AMS goes with it.
     */
    private function saveReceipt(int $number, AcuerdoPredial $agreement, DocumentoPredial $invoice, string $concept, AbonoPredial $payment, string $account, string $bridgeAccount, WriteGuard $guard, string $user, string $userNick, AuditContext $audit): int
    {
        $today = self::today($audit);
        $entries = ContabilizacionReciboCaja::buildEntries($this->connection, $agreement->cadastralCode, array_map(self::yearAmounts(...), $invoice->years), $bridgeAccount, ContabilizacionReciboCaja::fiscalYear($today));
        $receipt = ContabilizacionReciboCaja::recordReceipt($this->connection, $entries, $concept, $invoice->total, $agreement->payer, $account, $invoice->consecutive, $today, $guard, self::collectedIn($payment), $userNick);
        (new OrigenRecibo(OrigenRecibo::AGREEMENT_PAYMENT, (string) $number))->save($this->connection, $receipt);
        $this->copy->mark($invoice->consecutive, 'P');
        $this->notices->collected($receipt, $invoice, PagoRecibo::exact($invoice->total), 0, $today, $user, $audit->ipAddress);

        return $receipt;
    }

    /**
     * @param  array{agreement: int, third_party: string, amount: string, invoice: int, collected_in: string, account: string, receipt: int, cadastral_code: string, years: array<int, string>}  $payment
     */
    private function saveReversal(int $number, int $reversal, array $payment, string $description, string $date, WriteGuard $guard, string $user, string $today): void
    {
        Query::execute($this->connection, "UPDATE tesoabono SET estado = 'N' WHERE tipomovimiento = ? AND id_abono = ?", [self::PAYMENT, $number]);
        Query::execute($this->connection, "UPDATE tesoabono_det SET estado = 'N' WHERE tipomovimiento = ? AND id_abono = ?", [self::PAYMENT, $number]);
        $this->insertPayment([
            'id_abono' => $reversal,
            'idacuerdo' => $payment['agreement'],
            'fecha' => $date,
            'tercero' => $payment['third_party'],
            'valortotal' => $payment['amount'],
            'concepto' => $description,
            'tipomovimiento' => self::REVERSAL,
            'cierre' => $payment['invoice'],
            'recaudado' => $payment['collected_in'],
            'cuentabanco' => $payment['account'],
            'usuario' => $user,
            'recibo' => $payment['receipt'],
            'clave' => null,
        ]);
        foreach ($payment['years'] as $year => $amount) {
            $this->insertYear($reversal, (string) $year, $payment['cadastral_code'], $amount, self::REVERSAL);
        }
        $this->settleYears($payment['agreement'], $payment['cadastral_code'], array_keys($payment['years']), isPaid: false);

        $reader = $this->vouchers->reader();
        $voucher = new ComprobanteKey(AbonoAcuerdoService::VOUCHER_TYPE, $number);
        if ($reader->activeHeaderExists($voucher)) {
            $lines = array_map(static fn (ComprobanteLine $line): ComprobanteLine => $line->swapped(), $reader->lines($voucher));
            $this->vouchers->create(AbonoAcuerdoService::REVERSAL_VOUCHER_TYPE, $reversal, $date, $description, $lines, CabeceraTotals::Full, $guard);
        }
        if ($payment['receipt'] > 0) {
            $this->reverseReceipt($payment['receipt'], $today, $guard);
        }
    }

    /** Its budget lines stay: every budget report leaves out those of an annulled receipt. */
    private function reverseReceipt(int $receipt, string $today, WriteGuard $guard): void
    {
        $concept = (string) (Query::select($this->connection, 'SELECT descripcion FROM tesoreciboscaja WHERE id_recibos = ?', [$receipt])[0]['descripcion'] ?? '');
        $voucher = new ComprobanteKey(ContabilizacionReciboCaja::VOUCHER_TYPE, $receipt);
        if ($this->vouchers->reader()->stands($voucher)) {
            $this->vouchers->addReversal($voucher, $today, "Reversión de {$concept}", CabeceraTotals::DebitCredit, $guard);
        }
        Query::execute($this->connection, "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = ?", [$receipt]);
        Query::execute($this->connection, "UPDATE tesoreciboscaja_det SET estado = 'N' WHERE id_recibos = ?", [$receipt]);
    }

    /**
     * Marks the years in the agreement and in the property's own appraisals.
     *
     * @param  list<int>  $years
     */
    private function settleYears(int $agreement, string $cadastralCode, array $years, bool $isPaid): void
    {
        foreach ($years as $year) {
            Query::execute($this->connection, 'UPDATE tesoacuerdopredial_det SET estado = ? WHERE idacuerdo = ? AND vigencia = ?', [$isPaid ? 'P' : 'S', $agreement, $year]);
            Query::execute($this->connection, 'UPDATE tesoprediosavaluos SET pago = ? WHERE codigocatastral = ? AND vigencia = ?', [$isPaid ? 'S' : 'N', $cadastralCode, $year]);
        }
    }

    /**
     * @param  array<string, scalar|null>  $columns
     */
    private function insertPayment(array $columns): void
    {
        $columns += ['estado' => 'S', 'cuentacaja' => ''];
        Query::execute(
            $this->connection,
            'INSERT INTO tesoabono ('.implode(', ', array_keys($columns)).') VALUES ('.implode(', ', array_fill(0, count($columns), '?')).')',
            array_values($columns),
        );
    }

    private function insertYear(int $number, string $year, string $cadastralCode, string $amount, string $movement): void
    {
        Query::execute(
            $this->connection,
            "INSERT INTO tesoabono_det (id_abono, vigencia, codcatastral, valor, estado, tipomovimiento) VALUES (?, ?, ?, ?, 'S', ?)",
            [$number, $year, $cadastralCode, $amount, $movement],
        );
    }

    /**
     * @return array{agreement: int, third_party: string, amount: string, invoice: int, collected_in: string, account: string, receipt: int, cadastral_code: string, years: array<int, string>}
     *
     * @throws InvalidAbono when there is none to reverse, or a newer one of its agreement stands
     */
    private function active(int $number, bool $lock = false): array
    {
        $row = Query::select(
            $this->connection,
            "SELECT a.idacuerdo, a.tercero, a.valortotal, a.cierre, a.recaudado, a.cuentabanco, a.recibo, ac.codcatastral
               FROM tesoabono a JOIN tesoacuerdopredial ac ON ac.idacuerdo = a.idacuerdo
              WHERE a.tipomovimiento = ? AND a.estado = 'S' AND a.id_abono = ?".($lock ? ' FOR UPDATE' : ''),
            [self::PAYMENT, $number],
        )[0] ?? throw new InvalidAbono("El abono {$number} no existe o ya fue reversado.");
        $newest = (int) Query::select($this->connection, "SELECT MAX(id_abono) AS newest FROM tesoabono WHERE tipomovimiento = ? AND estado = 'S' AND idacuerdo = ?".($lock ? ' FOR UPDATE' : ''), [self::PAYMENT, $row['idacuerdo']])[0]['newest'];
        if ($newest !== $number) {
            throw new InvalidAbono("Solo se puede reversar el último abono del acuerdo {$row['idacuerdo']}, que es el {$newest}.");
        }
        $years = Query::select($this->connection, "SELECT vigencia, valor FROM tesoabono_det WHERE tipomovimiento = ? AND estado = 'S' AND id_abono = ? ORDER BY vigencia", [self::PAYMENT, $number]);

        return [
            'agreement' => (int) $row['idacuerdo'],
            'third_party' => (string) $row['tercero'],
            'amount' => (string) $row['valortotal'],
            'invoice' => (int) $row['cierre'],
            'collected_in' => (string) $row['recaudado'],
            'account' => (string) $row['cuentabanco'],
            'receipt' => (int) $row['recibo'],
            'cadastral_code' => (string) $row['codcatastral'],
            'years' => array_map(strval(...), array_column($years, 'valor', 'vigencia')),
        ];
    }

    /**
     * The payment already saved with its key, or null.
     *
     * @return array{number: int, receipt: int, invoice: int}|null
     *
     * @throws InvalidAbono when the key saved another one: its answer was lost, and the screen went on with this one
     */
    private function stored(AbonoPredial $payment): ?array
    {
        $row = Query::select($this->connection, 'SELECT id_abono, idacuerdo, fecha, valortotal, recaudado, cuentabanco, recibo, cierre FROM tesoabono WHERE clave = ?', [$payment->key])[0] ?? null;
        if ($row === null) {
            return null;
        }
        $amount = Cents::nearest((string) $row['valortotal']);
        $isSame = (int) $row['idacuerdo'] === $payment->agreement && $amount === $payment->amount && $row['fecha'] === $payment->date
            && $row['recaudado'] === self::collectedIn($payment) && ($payment->bankAccount === null || $row['cuentabanco'] === $payment->bankAccount);
        if (! $isSame) {
            throw new InvalidAbono("La pantalla ya guardó el abono {$row['id_abono']} (acuerdo {$row['idacuerdo']}, \$".number_format($amount / 100, 2).'), que no es este. Si este falta, guárdelo otra vez.', true);
        }

        return ['number' => (int) $row['id_abono'], 'receipt' => (int) $row['recibo'], 'invoice' => (int) $row['cierre']];
    }

    /**
     * @param  array{number: int, receipt: int, invoice: int}  $saved
     */
    private function told(array $saved): AbonoGuardado
    {
        return new AbonoGuardado($saved['number'], $saved['receipt'] === 0 ? '' : $this->notices->tellCollected($saved['receipt'], DocumentoPredial::AUTHORIZED_INVOICE, $saved['invoice']));
    }

    /**
     * Both dates a payment writes on: its own, and today, its receipt's.
     *
     * @throws InvalidAbono when one is in a closed period
     */
    private function openGuard(string $user, string $date, AuditContext $audit): WriteGuard
    {
        $guard = WriteGuard::forUser(new PeriodoCerrado($this->connection), $user);
        try {
            $guard->assertOpen([$date, self::today($audit)]);
        } catch (InvalidComprobanteWrite $e) {
            throw new InvalidAbono($e->getMessage(), previous: $e);
        }

        return $guard;
    }

    /**
     * @throws InvalidAbono
     */
    private function parameters(): ParametrosContables
    {
        $parameters = ParametrosContables::load($this->connection);

        return $parameters->bridgeAccount !== '' ? $parameters : throw new InvalidAbono('Falta la cuenta puente en Parametrización › Parámetros Tesorería.');
    }

    /**
     * @throws InvalidAbono
     */
    private function debitAccount(AbonoPredial $payment, ParametrosContables $parameters): string
    {
        if ($payment->bankAccount === null) {
            return $parameters->cashAccount !== '' ? $parameters->cashAccount : throw new InvalidAbono('Falta la cuenta de caja en Parametrización › Parámetros Tesorería.');
        }
        $isActive = Query::select($this->connection, "SELECT 1 FROM tesobancosctas WHERE cuenta = ? AND estado = 'S' LIMIT 1", [$payment->bankAccount]) !== [];

        return $isActive ? $payment->bankAccount : throw new InvalidAbono('La cuenta bancaria no existe o está inactiva.');
    }

    /**
     * A year of the invoice as ContabilizacionReciboCaja books it: each
     * interest net of its discount.
     *
     * @param  array<string, int|string>  $year
     * @return array<string, int|bool>
     */
    private static function yearAmounts(array $year): array
    {
        return [
            ...ContabilizacionReciboCaja::emptyYear((int) $year['fiscal_year']),
            'property' => (int) $year['property'],
            'property_incentive_discount' => (int) $year['incentive_discount'],
            'property_interest' => (int) $year['property_interest'] - (int) $year['property_interest_discount'],
            'environmental' => (int) $year['environmental'],
            'environmental_interest' => (int) $year['environmental_interest'] - (int) $year['environmental_interest_discount'],
            'environmental_charged' => (int) $year['environmental'] > 0,
            'fire_department' => (int) $year['fire_department'],
            'fire_department_interest' => (int) $year['fire_department_interest'] - (int) $year['fire_department_interest_discount'],
            'street_lighting' => (int) $year['street_lighting'],
            'administrative_charge' => (int) $year['administrative_charge'],
            'total' => (int) $year['total'],
        ];
    }

    private static function collectedIn(AbonoPredial $payment): string
    {
        return $payment->bankAccount === null ? 'caja' : 'banco';
    }

    /**
     * @param  list<int>  $years
     */
    private static function receiptConcept(array $years): string
    {
        return 'Años liquidados: '.implode(' ', $years);
    }

    private static function today(AuditContext $audit): string
    {
        return substr($audit->recordedAt, 0, 10);
    }

    private static function tooLate(): InvalidAbono
    {
        return new InvalidAbono('El intento anterior se demoró demasiado y su liquidación se anuló en AMS. Guarde el abono otra vez.', true);
    }

    /** What staff can do something about; the rest goes to the log. */
    private static function reason(Throwable $e): string
    {
        if ($e instanceof InvalidAbono || $e instanceof InvalidComprobanteWrite || $e instanceof MissingAccounts) {
            return $e->getMessage();
        }
        error_log("Abono a un acuerdo de predial: {$e}");

        return 'ocurrió un error inesperado. Intente de nuevo.';
    }
}
