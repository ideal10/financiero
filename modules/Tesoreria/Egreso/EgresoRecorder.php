<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Query;
use DateTimeImmutable;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\OrdenCronologico;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use Modules\Tesoreria\RetencionPago\RetencionDefinicion;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;
use Modules\Tesoreria\RetencionPago\RetencionParametrizacionCheck;
use mysqli;
use Throwable;

/**
 * Guarda los egresos que pagan una obligación (`tesoordenpago`), completa o por
 * partes. Cada acción va en una transacción con su comprobante (tipo 6) y su
 * auditoría, y primero bloquea la obligación: dos personas que la pagan a la vez
 * esperan turno y la segunda ve el saldo que dejó la primera.
 *
 * Crear (movimiento 201) escribe:
 * - `tesoegresos`, con lo que paga este egreso, no la obligación completa;
 * - `tesoegresos_det` y `tesoegresos_retenciones`, lo pagado y retenido por
 *   rubro, de donde lo leen los reportes (PagosSql);
 * - la obligación en P si quedó pagada; con saldo sigue en S;
 * - las retenciones de la obligación con `pasa_ppto` en S;
 * - con cheque, el consecutivo de la chequera y el cheque usado;
 *   `tesoegresos_cheque`, con el número del cheque o de la transferencia;
 * - `pptorecibopagoppto`, una fila por rubro pagado;
 * - `pptoretencionpago`, los rubros de ingreso de las retenciones propias;
 * - el comprobante (EgresoAsiento).
 *
 * Reversar (movimiento 401) y Anular quitan esa afectación, liberan o anulan el
 * cheque y devuelven el saldo a la obligación.
 *
 * Una obligación con una retención mal parametrizada para el presupuesto no se
 * paga hasta corregirla: antes `pptoretencionpago` quedaba incompleta.
 */
final class EgresoRecorder
{
    public const int VOUCHER_TYPE = 6;

    public const string WITHHOLDINGS_ON_DISBURSEMENT = 'Esta entidad contabiliza las retenciones en el egreso (conta_pago 2); la pantalla nueva aún no lo hace.';

    public const string ORDER_NOT_AVAILABLE = 'La obligación no existe, ya está pagada o no está activa.';

    public const string BALANCE_CHANGED = 'El saldo de la obligación cambió mientras hacía el egreso: vuelva a elegirla y revise cuánto queda por pagar.';

    public const string BEFORE_ORDER = 'La fecha no puede ser anterior a la de la obligación (%s).';

    public const string MEDIUM_REQUIRED = 'La obligación es sin situación de fondos: se paga con un medio de pago.';

    public const string MEDIUM_NOT_ALLOWED = 'La obligación se paga con cheque, transferencia o efectivo.';

    public const string MEDIUM_NOT_FOUND = 'El medio de pago no existe o no está activo.';

    public const string BANK_NOT_FOUND = 'La cuenta bancaria no existe, no está activa o no es de las que pueden pagar esta obligación.';

    public const string CHEQUE_NOT_AVAILABLE = 'El cheque %s ya se usó o está anulado.';

    public const string CHEQUE_OF_ANOTHER = 'El cheque %s ya paga el egreso %d, de otro beneficiario.';

    public const string NO_CASH_ACCOUNT = 'Los parámetros de tesorería no tienen cuenta de caja.';

    public const string NOT_ACTIVE = 'Solo se pueden modificar los egresos activos.';

    public const string REVERSAL_BEFORE = 'La fecha de reversión no puede ser menor a la fecha de creación del documento.';

    public const string SHORT_DESCRIPTION = 'Descripción insuficiente.';

    public const string LOCKED = 'No es posible anular, la fecha está bloqueada';

    public const string OTHER_YEAR = 'La fecha debe ser del mismo año del egreso.';

    private const array LINE_COLUMNS = ['Rubro', 'Fuente', 'Valor', 'Retenciones', 'Neto'];

    public function __construct(
        private readonly mysqli $connection,
        private readonly EgresoCatalog $catalog,
        private readonly SaldoContable $funds,
    ) {
    }

    /**
     * Calcula el egreso sin guardar nada: lo que se paga de cada rubro, el
     * comprobante y, si algo lo impide, por qué.
     *
     * @throws InvalidEgreso si la obligación no se puede pagar o los valores no sirven
     */
    public function preview(NuevoEgreso $egreso): EgresoLiquidado
    {
        $settled = $this->settle($egreso);
        if (! $egreso->hasPayment()) {
            return $settled;
        }
        try {
            $settled = $this->withPayment($egreso, $settled);
            $refusal = $this->funds->refusal(SaldoContable::outgoing($settled->entries), $egreso->date);

            return $refusal === '' ? $settled : new EgresoLiquidado($settled->order, $settled->previous, $settled->paid, $settled->payment, $settled->entries, $refusal);
        } catch (InvalidEgreso $e) {
            return new EgresoLiquidado($settled->order, $settled->previous, $settled->paid, refusal: $e->getMessage());
        }
    }

    /**
     * @return int el número del egreso
     *
     * @throws InvalidEgreso si la obligación no se puede pagar o el pago no sirve
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir (periodo cerrado…)
     */
    public function create(NuevoEgreso $egreso, WriteGuard $guard, AuditoriaEgreso $audit): int
    {
        return $this->atomically(function () use ($egreso, $guard, $audit): int {
            $this->lockOrder($egreso->order);
            // El catálogo lee por otra conexión: con el bloqueo ya ve lo que confirmó quien pagó antes.
            $settled = $this->withPayment($egreso, $this->settle($egreso));
            ['order' => $order, 'paid' => $paid, 'payment' => $payment] = get_object_vars($settled);
            if ($egreso->balance === null || abs($egreso->balance - $paid->balance()) > 0.01) {
                throw new InvalidEgreso(self::BALANCE_CHANGED);
            }
            $refusal = $this->funds->refusalToSave($this->connection, SaldoContable::outgoing($settled->entries), $egreso->date);
            if ($refusal !== '') {
                throw new InvalidEgreso($refusal);
            }

            $number = (int) (Query::select($this->connection, 'SELECT COALESCE(MAX(id_egreso), 0) + 1 AS siguiente FROM tesoegresos FOR UPDATE')[0]['siguiente'] ?? 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoegresos (id_egreso, id_comp, id_orden, fecha, vigencia, valortotal, retenciones, valorpago, concepto, banco, cheque, tercero, cuentabanco, estado, pago, tipo_propa, tipo_mov, user) VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?, '201', ?)",
                [
                    (string) $number, $order->number, $egreso->date, $egreso->year(),
                    (string) $paid->gross(), (string) $paid->withheld(), (string) $paid->net(),
                    $egreso->concept, $payment->account, $payment->document, $order->thirdParty, $payment->bankAccount,
                    $payment->storedType(), $payment->mediumId, $audit->login,
                ],
            );
            $this->writeLines($number, $order, $paid);
            Query::execute($this->connection, "UPDATE tesoordenpago_retenciones SET pasa_ppto = 'S' WHERE id_orden = ?", [$order->number]);
            $this->useDocument($number, $payment);
            $this->writeBudget($number, $egreso->year(), $order, $paid);
            $this->refreshOrder($order->number);

            $voucher = (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $egreso->date, $egreso->concept, $settled->entries, CabeceraTotals::DebitCredit, $guard);
            Query::execute($this->connection, "UPDATE tesoegresos SET id_comp = ? WHERE id_egreso = ? AND tipo_mov = '201'", [(string) $voucher->headerId, (string) $number]);

            $saved = $this->snapshot($number);
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(self::context($number) + $saved['fields'] + [
                'Saldo de la obligación' => AuditDetail::amount($paid->balance()).' → '.AuditDetail::amount($paid->remaining()),
            ], self::LINE_COLUMNS, $saved['lines']));

            return $number;
        });
    }

    /**
     * Reversa un egreso activo: queda en R, una fila 401 guarda la fecha y la
     * descripción, se borra su afectación presupuestal, la obligación recupera
     * el saldo y el comprobante tiene su reversión (tipo 2006).
     *
     * @param  bool  $isChequeReusable  si el cheque no se entregó y se puede volver a usar; si no, queda anulado
     *
     * @throws InvalidEgreso
     * @throws InvalidComprobanteWrite
     */
    public function reverse(int $number, string $date, string $description, WriteGuard $guard, AuditoriaEgreso $audit, bool $isChequeReusable = false): void
    {
        $this->assertDate($date);
        $description = trim($description);
        if (mb_strlen($description) <= 12) {
            throw new InvalidEgreso(self::SHORT_DESCRIPTION);
        }
        if (mb_strlen($description) > NuevoEgreso::CONCEPT_LENGTH) {
            throw new InvalidEgreso(NuevoEgreso::CONCEPT_TOO_LONG);
        }

        $this->atomically(function () use ($number, $date, $description, $guard, $audit, $isChequeReusable): void {
            $stored = $this->lockActive($number);
            if ($date < $stored['fecha']) {
                throw new InvalidEgreso(self::REVERSAL_BEFORE);
            }
            $this->assertNotUsed((string) $stored['id_orden']);
            $saved = $this->snapshot($number);

            Query::execute($this->connection, "UPDATE tesoegresos SET estado = 'R' WHERE id_egreso = ? AND tipo_mov = '201'", [(string) $number]);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoegresos (id_egreso, id_comp, id_orden, fecha, vigencia, valortotal, retenciones, valorpago, concepto, banco, cheque, tercero, cuentabanco, estado, pago, tipo_propa, tipo_mov, user) VALUES (?, 0, ?, ?, ?, 0, 0, 0, ?, '', '', '', '', 'R', '', '', '401', ?)",
                [(string) $number, (string) $stored['id_orden'], $date, substr($date, 0, 4), $description, $audit->login],
            );
            $undone = $this->undo($number, $stored, 'REVERSADO', $isChequeReusable);
            (new ComprobanteStore($this->connection))->addReversal(new ComprobanteKey(self::VOUCHER_TYPE, $number), $date, $description, CabeceraTotals::DebitCredit, $guard);

            $this->audit($audit, AuditAction::Reverse, $number, new AuditDetail(self::context($number) + $saved['fields'] + [
                'Estado' => 'Activo → Reversado',
                'Fecha de la reversión' => $date,
                'Descripción de la reversión' => $description,
            ] + $undone, self::LINE_COLUMNS, $saved['lines']));
        });
    }

    /**
     * Anula un egreso activo y su comprobante: queda en N, se borra su
     * afectación presupuestal y la obligación recupera el saldo.
     *
     * @param  bool  $isChequeReusable  si el cheque no se entregó y se puede volver a usar; si no, queda anulado
     *
     * @throws InvalidEgreso
     * @throws InvalidComprobanteWrite
     */
    public function annul(int $number, WriteGuard $guard, AuditoriaEgreso $audit, bool $isChequeReusable = false): void
    {
        $this->atomically(function () use ($number, $guard, $audit, $isChequeReusable): void {
            $stored = $this->lockActive($number);
            if (! (new PeriodoCerrado($this->connection))->isOpenFor($guard->userDocument, (string) $stored['fecha'])) {
                throw new InvalidEgreso(self::LOCKED);
            }
            $this->assertNotUsed((string) $stored['id_orden']);
            $saved = $this->snapshot($number);

            Query::execute($this->connection, "UPDATE tesoegresos SET estado = 'N' WHERE id_egreso = ? AND tipo_mov = '201'", [(string) $number]);
            $undone = $this->undo($number, $stored, 'ANULADO', $isChequeReusable);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            $hasVoucher = (new ComprobanteReader($this->connection))->activeHeaderExists($key);
            if ($hasVoucher) {
                (new ComprobanteStore($this->connection))->annul($key, $guard);
            }

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail(self::context($number) + $saved['fields'] + [
                'Estado' => 'Activo → Anulado',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tenía uno activo',
            ] + $undone, self::LINE_COLUMNS, $saved['lines']));
        });
    }

    /**
     * Cambia la fecha (en el mismo año) y el concepto de un egreso activo y de
     * su comprobante. Los valores no se cambian: se anula y se hace otro.
     *
     * @throws InvalidEgreso
     * @throws InvalidComprobanteWrite
     */
    public function update(int $number, string $date, string $concept, WriteGuard $guard, AuditoriaEgreso $audit): void
    {
        $concept = trim($concept);
        $this->assertDate($date);
        if ($concept === '') {
            throw new InvalidEgreso(NuevoEgreso::MISSING_DATA);
        }
        if (mb_strlen($concept) > NuevoEgreso::CONCEPT_LENGTH) {
            throw new InvalidEgreso(NuevoEgreso::CONCEPT_TOO_LONG);
        }

        $this->atomically(function () use ($number, $date, $concept, $guard, $audit): void {
            $stored = $this->lockActive($number);
            $storedDate = (string) $stored['fecha'];
            if (substr($date, 0, 4) !== substr($storedDate, 0, 4)) {
                throw new InvalidEgreso(self::OTHER_YEAR);
            }
            if ($date !== $storedDate) {
                $order = Query::select($this->connection, "SELECT fecha FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201'", [(string) $stored['id_orden']])[0] ?? null;
                $this->assertPaymentDate($date, (string) ($order['fecha'] ?? ''), $number, $storedDate);
            }

            $before = $this->snapshot($number);
            Query::execute($this->connection, "UPDATE tesoegresos SET fecha = ?, concepto = ? WHERE id_egreso = ? AND tipo_mov = '201'", [$date, $concept, (string) $number]);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            if ((new ComprobanteReader($this->connection))->activeHeaderExists($key)) {
                (new ComprobanteStore($this->connection))->updateHeader($key, $date, $concept, $guard);
            }
            $after = $this->snapshot($number);

            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(self::context($number), $before['fields'], $after['fields'], self::LINE_COLUMNS, $before['lines'], $after['lines']));
        });
    }

    /**
     * Por qué no se puede cambiar, reversar ni anular un egreso, o vacío.
     */
    public function lockReason(EgresoDetail $egreso, string $userDocument): string
    {
        if ($egreso->status !== 'S') {
            return match ($egreso->status) {
                'R' => 'está reversado',
                default => 'está anulado',
            };
        }
        if (! (new PeriodoCerrado($this->connection))->isOpenFor($userDocument, $egreso->date)) {
            return 'su fecha está en un periodo cerrado';
        }
        if ((new ComprobanteReader($this->connection))->isInClosedReconciliation(new ComprobanteKey(self::VOUCHER_TYPE, $egreso->number))) {
            return 'está en una conciliación bancaria cerrada';
        }

        return $this->usedBy($egreso->order);
    }

    /**
     * La obligación, lo ya pagado y lo que paga este egreso, sin mirar con qué.
     *
     * @throws InvalidEgreso
     */
    private function settle(NuevoEgreso $egreso): EgresoLiquidado
    {
        if ($this->catalog->withholdingAccounting() === '2') {
            throw new InvalidEgreso(self::WITHHOLDINGS_ON_DISBURSEMENT);
        }
        $order = ctype_digit($egreso->order) ? $this->catalog->order($egreso->order) : null;
        if ($order === null) {
            throw new InvalidEgreso(self::ORDER_NOT_AVAILABLE);
        }
        self::assertBalanced($order);
        $this->assertWithholdings($order);
        $previous = $this->catalog->payments($order->number);

        return new EgresoLiquidado($order, $previous, PagoOrden::of($order, $previous, $egreso->lines));
    }

    /**
     * @throws InvalidEgreso
     */
    private function withPayment(NuevoEgreso $egreso, EgresoLiquidado $settled): EgresoLiquidado
    {
        $order = $settled->order;
        $this->assertPaymentDate($egreso->date, $order->date);
        $payment = $this->payment($egreso, $order);
        foreach ($settled->paid->lines as $line) {
            if ($line->net() > 0 && $line->line->debitAccount === '') {
                throw new InvalidEgreso("La obligación no tiene cuenta contable para el rubro {$line->line->account}.");
            }
        }

        return new EgresoLiquidado($order, $settled->previous, $settled->paid, $payment, (new EgresoAsiento())->lines($order->thirdParty, $settled->paid, $payment));
    }

    /**
     * Lo que sale del banco es lo que se causó: una obligación cuyos rubros o
     * retenciones no suman su valor dejaría el comprobante distinto del pago.
     *
     * @throws InvalidEgreso
     */
    private static function assertBalanced(OrdenPorPagar $order): void
    {
        $withheld = array_sum(array_map(static fn (RetencionOrden $withholding): float => $withholding->value, $order->withholdings));
        foreach ([
            ['sus rubros suman', $order->orderValue, $order->linesTotal(), 'vale'],
            ['sus retenciones suman', $order->withholdingsValue, $withheld, 'dice que retiene'],
        ] as [$what, $expected, $found, $says]) {
            if (abs($expected - $found) > 0.01) {
                throw new InvalidEgreso("La obligación {$order->number} no cuadra: {$says} $".AuditDetail::amount($expected)." y {$what} $".AuditDetail::amount($found).'. Corríjala antes de pagarla.');
            }
        }
    }

    /**
     * @throws InvalidEgreso con lo que le falta a la parametrización de una retención
     */
    private function assertWithholdings(OrdenPorPagar $order): void
    {
        $definitions = RetencionDefiniciones::forMysqli($this->connection);
        try {
            RetencionParametrizacionCheck::forMysqli($this->connection)->assertUsable(
                array_values(array_filter(array_map(static fn (RetencionOrden $withholding): ?RetencionDefinicion => $definitions->byCode($withholding->code), $order->withholdings))),
                checksConcepts: false,
            );
        } catch (InvalidRetencionPago $e) {
            throw new InvalidEgreso($e->getMessage(), previous: $e);
        }
    }

    /**
     * @param  int  $number  el egreso que se edita; 0 al crear
     *
     * @throws InvalidEgreso
     */
    private function assertPaymentDate(string $date, string $orderDate, int $number = 0, string $storedDate = ''): void
    {
        if ($date < $orderDate) {
            throw new InvalidEgreso(sprintf(self::BEFORE_ORDER, implode('/', array_reverse(explode('-', $orderDate)))));
        }
        $refusal = OrdenCronologico::egresos($this->connection)->refusal($date, $number, $storedDate);
        if ($refusal !== '') {
            throw new InvalidEgreso($refusal);
        }
    }

    private function payment(NuevoEgreso $egreso, OrdenPorPagar $order): FormaPago
    {
        if ($order->isPaidThroughMedium() !== ($egreso->paymentType === FormaPago::MEDIUM)) {
            throw new InvalidEgreso($order->isPaidThroughMedium() ? self::MEDIUM_REQUIRED : self::MEDIUM_NOT_ALLOWED);
        }

        switch ($egreso->paymentType) {
            case FormaPago::MEDIUM:
                $medium = $this->catalog->paymentMedium($egreso->mediumId);
                if ($medium === null || $medium['account'] === '') {
                    throw new InvalidEgreso(self::MEDIUM_NOT_FOUND);
                }

                return new FormaPago(FormaPago::MEDIUM, $medium['account'], mediumId: $medium['id']);
            case FormaPago::CASH:
                $cash = $this->catalog->cashAccount();
                if ($cash['account'] === '') {
                    throw new InvalidEgreso(self::NO_CASH_ACCOUNT);
                }

                return new FormaPago(FormaPago::CASH, $cash['account']);
            default:
                $bank = $this->catalog->bankAccount($egreso->bankAccount, $egreso->paymentType, $order->sources());
                if ($bank === null) {
                    throw new InvalidEgreso(self::BANK_NOT_FOUND);
                }
                $payment = new FormaPago($egreso->paymentType, $bank['account'], $bank['number'], $egreso->document);
                if ($payment->type === FormaPago::CHEQUE) {
                    $this->assertCheque($payment, $order->thirdParty);
                }

                return $payment;
        }
    }

    /**
     * Un mismo cheque puede pagar varias obligaciones de un beneficiario, pero
     * no las de dos.
     *
     * @throws InvalidEgreso
     */
    private function assertCheque(FormaPago $payment, string $thirdParty): void
    {
        $others = $this->catalog->paymentsWithDocument($payment);
        foreach ($others as $other) {
            if ($other['third_party'] !== $thirdParty) {
                throw new InvalidEgreso(sprintf(self::CHEQUE_OF_ANOTHER, $payment->document, $other['number']));
            }
        }
        $status = Query::select($this->connection, 'SELECT estado FROM tesocheques WHERE cuentabancaria = ? AND cheque = ? LIMIT 1', [$payment->bankAccount, $payment->document])[0]['estado'] ?? 'S';
        if ($status !== 'S' && $others === []) {
            throw new InvalidEgreso(sprintf(self::CHEQUE_NOT_AVAILABLE, $payment->document));
        }
    }

    /**
     * Lo que paga de cada rubro de la obligación. También guarda los que no
     * paga: sin su fila, un reporte entendería que los pagó completos.
     */
    private function writeLines(int $number, OrdenPorPagar $order, PagoOrden $paid): void
    {
        $byLine = [];
        foreach ($paid->lines as $line) {
            $byLine[$line->line->id] = $line;
        }
        foreach (Query::select($this->connection, 'SELECT id_det FROM tesoordenpago_det WHERE id_orden = ? ORDER BY id_det', [$order->number]) as $row) {
            $line = $byLine[(int) $row['id_det']] ?? null;
            Query::execute(
                $this->connection,
                'INSERT INTO tesoegresos_det (id_egreso, id_orden_det, id_orden, valor_bruto, valor_retencion, valor_neto) VALUES (?, ?, ?, ?, ?, ?)',
                [$number, (int) $row['id_det'], $order->number, $line?->gross ?? 0, $line?->withheldTotal() ?? 0, $line?->net() ?? 0],
            );
            foreach ($line->withheld ?? [] as $withholding => $value) {
                if ($value > 0) {
                    Query::execute($this->connection, 'INSERT INTO tesoegresos_retenciones (id_egreso, id_orden_det, id_retencion, valor) VALUES (?, ?, ?, ?)', [$number, $line->line->id, (string) $withholding, $value]);
                }
            }
        }
    }

    private function writeBudget(int $number, string $year, OrdenPorPagar $order, PagoOrden $paid): void
    {
        foreach ($paid->lines as $line) {
            if ($line->gross > 0) {
                Query::execute($this->connection, 'INSERT INTO pptorecibopagoppto (cuenta, idrecibo, valor, vigencia) VALUES (?, ?, ?, ?)', [$line->line->account, (string) $number, (string) $line->gross, $year]);
            }
        }
        foreach ($order->withholdings as $withholding) {
            $value = $paid->withheldOf($withholding);
            if ($withholding->isForThirdParties || $value <= 0) {
                continue;
            }
            $shares = Reparto::of($value, array_column($withholding->budgetLines, 'percentage'), 100.0);
            foreach ($withholding->budgetLines as $index => $budgetLine) {
                Query::execute(
                    $this->connection,
                    "INSERT INTO pptoretencionpago (cuenta, idrecibo, valor, vigencia, tipo, fuente, seccion_presupuestal, medio_pago, vigencia_gasto, productoservicio) VALUES (?, ?, ?, ?, 'egreso', ?, ?, 'CSF', '1', ?)",
                    [$budgetLine['account'], (string) $number, (string) $shares[$index], $order->fiscalYear, $budgetLine['source'], $budgetLine['section'], $budgetLine['classifier_account']],
                );
            }
        }
    }

    private function useDocument(int $number, FormaPago $payment): void
    {
        if ($payment->type === FormaPago::CHEQUE) {
            $used = Query::execute($this->connection, "UPDATE tesocheques SET estado = 'P', destino = 'EGRESO', idcomp = ? WHERE cuentabancaria = ? AND cheque = ? AND estado = 'S'", [(string) $number, $payment->bankAccount, $payment->document]);
            // Con un cheque que ya paga otra obligación del beneficiario la chequera no avanza.
            if ($used > 0 || $this->catalog->paymentsWithDocument($payment) === []) {
                Query::execute($this->connection, "UPDATE tesochequeras SET consecutivo = consecutivo + 1 WHERE cuentabancaria = ? AND estado = 'S'", [$payment->bankAccount]);
            }
        }
        Query::execute($this->connection, "INSERT INTO tesoegresos_cheque (id_cheque, id_egreso, estado, motivo) VALUES (?, ?, 'S', '')", [$payment->document, (string) $number]);
    }

    /**
     * Quita lo que el egreso dejó en el presupuesto, en el cheque y en el saldo
     * de la obligación. El egreso ya tiene que estar anulado o reversado.
     *
     * @param  array<string, mixed>  $stored
     * @return array<string, string> lo que cambió, para la auditoría
     */
    private function undo(int $number, array $stored, string $reason, bool $isChequeReusable): array
    {
        Query::execute($this->connection, "DELETE FROM pptoretencionpago WHERE idrecibo = ? AND tipo = 'egreso'", [(string) $number]);
        Query::execute($this->connection, 'DELETE FROM pptorecibopagoppto WHERE idrecibo = ? AND vigencia = ?', [(string) $number, (string) $stored['vigencia']]);
        Query::execute($this->connection, "UPDATE tesoegresos_cheque SET estado = 'N', motivo = ? WHERE id_egreso = ?", [$reason, (string) $number]);
        $changes = [];
        if ($stored['pago'] === FormaPago::CHEQUE) {
            $changes['Cheque '.$stored['cheque']] = $this->releaseCheque($number, $stored, $isChequeReusable);
        }
        $changes['Obligación '.(int) $stored['id_orden']] = 'Queda con saldo por pagar de $'.AuditDetail::amount($this->refreshOrder((string) $stored['id_orden']));

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    private function releaseCheque(int $number, array $stored, bool $isReusable): string
    {
        // Si paga también otra obligación, sigue usado.
        $other = Query::select(
            $this->connection,
            "SELECT id_egreso FROM tesoegresos WHERE tipo_mov = '201' AND estado NOT IN ('N', 'R') AND pago = 'cheque' AND cuentabanco = ? AND cheque = ? LIMIT 1",
            [(string) $stored['cuentabanco'], (string) $stored['cheque']],
        )[0]['id_egreso'] ?? null;
        if ($other !== null) {
            Query::execute($this->connection, 'UPDATE tesocheques SET idcomp = ? WHERE cuentabancaria = ? AND cheque = ?', [(int) $other, (string) $stored['cuentabanco'], (string) $stored['cheque']]);

            return 'Sigue usado en el egreso '.(int) $other;
        }
        Query::execute(
            $this->connection,
            $isReusable
                ? "UPDATE tesocheques SET estado = 'S', destino = '', idcomp = '' WHERE cuentabancaria = ? AND cheque = ? AND destino = 'EGRESO' AND idcomp = ?"
                : "UPDATE tesocheques SET estado = 'N' WHERE cuentabancaria = ? AND cheque = ? AND destino = 'EGRESO' AND idcomp = ?",
            [(string) $stored['cuentabanco'], (string) $stored['cheque'], (string) $number],
        );

        return $isReusable ? 'Usado → Disponible' : 'Usado → Anulado';
    }

    /**
     * Deja la obligación en P si ya no tiene saldo y en S si lo tiene. No toca
     * una anulada ni reversada.
     *
     * @return float el saldo, sin descontar retenciones
     */
    private function refreshOrder(string $order): float
    {
        $balance = (float) (Query::select($this->connection, 'SELECT '.PagosSql::saldo('o')." AS saldo FROM tesoordenpago AS o WHERE o.id_orden = ? AND o.tipo_mov = '201'", [$order])[0]['saldo'] ?? 0);
        Query::execute($this->connection, "UPDATE tesoordenpago SET estado = ? WHERE id_orden = ? AND tipo_mov = '201' AND estado IN ('S', 'P')", [$balance > 0 ? 'S' : 'P', $order]);

        return $balance;
    }

    private function lockOrder(string $order): void
    {
        Query::select($this->connection, "SELECT id_orden FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201' FOR UPDATE", [$order]);
    }

    /**
     * La fila 201 de un egreso activo, bloqueada después de su obligación, en
     * el mismo orden que al crear.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidEgreso
     */
    private function lockActive(int $number): array
    {
        // Por la otra conexión: leer aquí antes de bloquear dejaría ver un saldo viejo (REPEATABLE READ).
        $order = $this->catalog->orderOf($number);
        if ($order === null) {
            throw new InvalidEgreso("El egreso {$number} no existe.");
        }
        $this->lockOrder($order);
        $row = Query::select($this->connection, "SELECT id_orden, fecha, vigencia, estado, pago, cheque, cuentabanco FROM tesoegresos WHERE id_egreso = ? AND tipo_mov = '201' FOR UPDATE", [(string) $number])[0];
        if ($row['estado'] !== 'S') {
            throw new InvalidEgreso(self::NOT_ACTIVE);
        }

        return $row;
    }

    /**
     * @throws InvalidEgreso
     */
    private function assertNotUsed(string $order): void
    {
        $reason = $this->usedBy($order);
        if ($reason !== '') {
            throw new InvalidEgreso("No se puede deshacer el pago: {$reason}.");
        }
    }

    /**
     * El documento vigente que se hizo después de pagar, o vacío.
     */
    private function usedBy(string $order): string
    {
        foreach ([
            'la obligación tiene la legalización de comisión %d' => "SELECT consecutivo AS n FROM teso_legalizacion WHERE cod_obligacion = ? AND estado = 'S' LIMIT 1",
            'la obligación tiene la devolución de comisión %d' => "SELECT id AS n FROM teso_devolucion_comision WHERE cod_obligacion = ? AND estado = 'S' LIMIT 1",
        ] as $reason => $sql) {
            $found = Query::select($this->connection, $sql, [$order])[0]['n'] ?? null;
            if ($found !== null) {
                return sprintf($reason, (int) $found);
            }
        }

        return '';
    }

    /**
     * El egreso como está guardado, para el detalle de la auditoría.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $row = Query::select($this->connection, "SELECT * FROM tesoegresos WHERE id_egreso = ? AND tipo_mov = '201'", [(string) $number])[0];
        $lines = Query::select(
            $this->connection,
            'SELECT d.cuentap, d.fuente, '.PagosSql::rubro('e', 'd')." AS bruto, COALESCE(p.valor_retencion, 0) AS retenido
               FROM tesoegresos e JOIN tesoordenpago_det d ON d.id_orden = e.id_orden AND d.tipo_mov = '201'
               LEFT JOIN tesoegresos_det p ON p.id_egreso = e.id_egreso AND p.id_orden_det = d.id_det
              WHERE e.id_egreso = ? AND e.tipo_mov = '201' ORDER BY d.id_det",
            [(string) $number],
        );

        return [
            'fields' => [
                'Obligación' => (string) (int) $row['id_orden'],
                'Fecha' => (string) $row['fecha'],
                'Beneficiario' => (string) $row['tercero'],
                'Concepto' => (string) $row['concepto'],
                'Valor' => AuditDetail::amount((float) $row['valortotal']),
                'Retenciones' => AuditDetail::amount((float) $row['retenciones']),
                'Valor pagado' => AuditDetail::amount((float) $row['valorpago']),
                'Forma de pago' => FormaPago::label((string) $row['pago'], (string) $row['tipo_propa']),
                'Cuenta contable' => (string) $row['banco'],
                'Cuenta bancaria' => (string) $row['cuentabanco'],
                'Cheque o transferencia' => (string) $row['cheque'],
            ],
            'lines' => array_map(static fn (array $line): array => [
                (string) $line['cuentap'],
                (string) $line['fuente'],
                AuditDetail::amount((float) $line['bruto']),
                AuditDetail::amount((float) $line['retenido']),
                AuditDetail::amount((float) $line['bruto'] - (float) $line['retenido']),
            ], array_values(array_filter($lines, static fn (array $line): bool => (float) $line['bruto'] > 0))),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function context(int $number): array
    {
        return ['Egreso' => (string) $number];
    }

    private function audit(AuditoriaEgreso $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditoriaEgresoLog($this->connection))->record($audit, $action, $number, $detail);
    }

    private function assertDate(string $date): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidEgreso(NuevoEgreso::MISSING_DATA);
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function atomically(callable $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $result;
    }
}
