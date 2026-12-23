<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Audit\AuditAction;
use App\Query;
use DateTimeImmutable;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use Modules\Tesoreria\RetencionPago\RetencionDefinicion;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;
use Modules\Tesoreria\RetencionPago\RetencionParametrizacionCheck;
use mysqli;
use Throwable;

/**
 * Writes disbursements (egresos) of payment orders, each action in one
 * transaction with its voucher (through the voucher store) and its audit.
 *
 * Create, as the Guardar button of teso-girarcheques-ccpet.php (movement
 * 201) did:
 * - `tesoegresos` (estado S, the next number), with the order's values;
 * - the order's withholdings marked as passed to the budget (`pasa_ppto`);
 * - for a cheque, the chequebook's counter and the cheque marked as used;
 * - `tesoegresos_cheque` with the cheque or transfer number;
 * - the order paid (estado P);
 * - `pptorecibopagoppto`: one row per budget line of the order;
 * - `pptoretencionpago`: the budget lines of its withholdings that are not
 *   for third parties;
 * - the voucher, type 6 with the disbursement's number (EgresoAsiento).
 *
 * Reverse (movement 401), annul and edit act on an active disbursement.
 *
 * Unlike the legacy page, the order, its values, accounts and the bank are
 * read here instead of trusted from the form, and these legacy bugs are
 * fixed: the chequebook counter and cheque were touched for transfers and
 * cash too; the voucher's cheque field stored two spaces and the transfer
 * number only (the cheque number never); a withholding's budget lines were
 * crossed with each other's (two lines wrote four rows); a reversal deleted
 * the budget withholdings of every document with the same number and could
 * leave the order paid when the year changed; the annulment also changed
 * the reversal row and allowed annulling twice.
 *
 * Una orden con una retención mal parametrizada para el presupuesto no se
 * paga hasta corregirla: antes `pptoretencionpago` quedaba incompleta.
 */
final class EgresoRecorder
{
    public const int VOUCHER_TYPE = 6;

    public const string WITHHOLDINGS_ON_DISBURSEMENT = 'Esta entidad contabiliza las retenciones en el egreso (conta_pago 2); la pantalla nueva aún no lo hace.';

    public const string ORDER_NOT_AVAILABLE = 'La orden de pago no existe o no está activa.';

    public const string ALREADY_PAID = 'No se puede almacenar, ya existe un egreso para esta orden';

    public const string NO_BALANCE = 'No hay saldo en dicha orden de pago';

    public const string MEDIUM_REQUIRED = 'La orden de pago es sin situación de fondos: se paga con un medio de pago.';

    public const string MEDIUM_NOT_ALLOWED = 'La orden de pago se paga con cheque, transferencia o efectivo.';

    public const string MEDIUM_NOT_FOUND = 'El medio de pago no existe o no está activo.';

    public const string BANK_NOT_FOUND = 'La cuenta bancaria no existe o no está activa.';

    public const string NO_CASH_ACCOUNT = 'Los parámetros de tesorería no tienen cuenta de caja.';

    public const string NOT_ACTIVE = 'Solo se pueden modificar los egresos activos.';

    public const string REVERSAL_BEFORE = 'La fecha de reversión no puede ser menor a la fecha de creación del documento.';

    public const string SHORT_DESCRIPTION = 'Descripción insuficiente.';

    public const string LOCKED = 'No es posible anular, la fecha está bloqueada';

    public const string OTHER_YEAR = 'La fecha debe ser del mismo año del egreso.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly EgresoCatalog $catalog,
    ) {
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
     * @return int the disbursement's number
     *
     * @throws InvalidEgreso when the order cannot be paid or the payment is not valid
     * @throws InvalidComprobanteWrite when the voucher store refuses the voucher (closed period…)
     */
    public function create(NuevoEgreso $egreso, WriteGuard $guard, AuditoriaEgreso $audit): int
    {
        if ($this->catalog->withholdingAccounting() === '2') {
            throw new InvalidEgreso(self::WITHHOLDINGS_ON_DISBURSEMENT);
        }
        $order = $this->catalog->order($egreso->order);
        if ($order === null) {
            throw new InvalidEgreso(self::ORDER_NOT_AVAILABLE);
        }
        if ($this->catalog->hasActiveDisbursement($order->number)) {
            throw new InvalidEgreso(self::ALREADY_PAID);
        }
        if ($order->orderValue <= 0 || $order->linesTotal() <= 0) {
            throw new InvalidEgreso(self::NO_BALANCE);
        }
        $this->assertWithholdings($order);
        $payment = $this->payment($egreso, $order);
        foreach ($order->lines as $line) {
            if ($line->debitAccount === '') {
                throw new InvalidEgreso("La orden de pago no tiene cuenta contable para el rubro {$line->account}.");
            }
        }
        $lines = (new EgresoAsiento())->lines($order, $payment);

        return $this->atomically(function () use ($egreso, $order, $payment, $lines, $guard, $audit): int {
            $number = (int) (Query::select($this->connection, 'SELECT COALESCE(MAX(id_egreso), 0) + 1 AS siguiente FROM tesoegresos FOR UPDATE')[0]['siguiente'] ?? 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoegresos (id_egreso, id_comp, id_orden, fecha, vigencia, valortotal, retenciones, valorpago, concepto, banco, cheque, tercero, cuentabanco, estado, pago, tipo_propa, tipo_mov, user) VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?, '201', ?)",
                [
                    (string) $number, $order->number, $egreso->date, $egreso->year(),
                    (string) $order->orderValue, (string) $order->withholdingsValue, (string) $order->netValue(),
                    $egreso->concept, $payment->account, $payment->document, $order->thirdParty, $payment->bankAccount,
                    $payment->storedType(), $payment->mediumId, $audit->login,
                ],
            );
            Query::execute($this->connection, "UPDATE tesoordenpago_retenciones SET pasa_ppto = 'S' WHERE id_orden = ?", [$order->number]);
            if ($payment->type === FormaPago::CHEQUE) {
                Query::execute($this->connection, "UPDATE tesochequeras SET consecutivo = consecutivo + 1 WHERE cuentabancaria = ? AND estado = 'S'", [$payment->bankAccount]);
                Query::execute($this->connection, "UPDATE tesocheques SET estado = 'P', destino = 'EGRESO', idcomp = ? WHERE cuentabancaria = ? AND cheque = ?", [(string) $number, $payment->bankAccount, $payment->document]);
            }
            Query::execute($this->connection, "INSERT INTO tesoegresos_cheque (id_cheque, id_egreso, estado, motivo) VALUES (?, ?, 'S', '')", [$payment->document, (string) $number]);
            Query::execute($this->connection, "UPDATE tesoordenpago SET estado = 'P' WHERE id_orden = ? AND estado = 'S' AND tipo_mov = '201'", [$order->number]);

            // Every line of the order, whatever its state, as the legacy page read them.
            foreach (Query::select($this->connection, "SELECT cuentap, valor FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201' ORDER BY id_det", [$order->number]) as $line) {
                Query::execute($this->connection, 'INSERT INTO pptorecibopagoppto (cuenta, idrecibo, valor, vigencia) VALUES (?, ?, ?, ?)', [(string) $line['cuentap'], (string) $number, (string) $line['valor'], $egreso->year()]);
            }
            foreach ($order->withholdings as $withholding) {
                if ($withholding->isForThirdParties) {
                    continue;
                }
                $shares = Reparto::of($withholding->value, array_column($withholding->budgetLines, 'percentage'), 100.0);
                foreach ($withholding->budgetLines as $index => $budgetLine) {
                    Query::execute(
                        $this->connection,
                        "INSERT INTO pptoretencionpago (cuenta, idrecibo, valor, vigencia, tipo, fuente, seccion_presupuestal, medio_pago, vigencia_gasto, productoservicio) VALUES (?, ?, ?, ?, 'egreso', ?, ?, 'CSF', '1', ?)",
                        [$budgetLine['account'], (string) $number, (string) $shares[$index], $order->fiscalYear, $budgetLine['source'], $budgetLine['section'], $budgetLine['classifier_account']],
                    );
                }
            }

            $voucher = (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $egreso->date, $egreso->concept, $lines, CabeceraTotals::DebitCredit, $guard);
            Query::execute($this->connection, "UPDATE tesoegresos SET id_comp = ? WHERE id_egreso = ? AND tipo_mov = '201'", [(string) $voucher->headerId, (string) $number]);
            (new AuditoriaEgresoLog($this->connection))->record($audit, AuditAction::Create, $number);

            return $number;
        });
    }

    /**
     * Reverses an active disbursement (movement 401) as the legacy page's
     * "401-REVERSAR DOCUMENTO" did: the disbursement gets estado R, a 401 row
     * records the date and description, its budget withholdings are deleted,
     * the order is payable again (estado S) and the voucher gets its reversal
     * (type 2006, the lines swapped). The cheque, `tesoegresos_cheque` and
     * `pptorecibopagoppto` stay as they were.
     *
     * @throws InvalidEgreso
     * @throws InvalidComprobanteWrite
     */
    public function reverse(int $number, string $date, string $description, WriteGuard $guard, AuditoriaEgreso $audit): void
    {
        $stored = $this->active($number);
        $this->assertDate($date);
        if ($date < $stored['fecha']) {
            throw new InvalidEgreso(self::REVERSAL_BEFORE);
        }
        $description = trim($description);
        if (mb_strlen($description) <= 12) {
            throw new InvalidEgreso(self::SHORT_DESCRIPTION);
        }
        if (mb_strlen($description) > NuevoEgreso::CONCEPT_LENGTH) {
            throw new InvalidEgreso(NuevoEgreso::CONCEPT_TOO_LONG);
        }

        $this->atomically(function () use ($number, $date, $description, $stored, $guard, $audit): void {
            Query::execute($this->connection, "UPDATE tesoegresos SET estado = 'R' WHERE id_egreso = ? AND tipo_mov = '201'", [(string) $number]);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoegresos (id_egreso, id_comp, id_orden, fecha, vigencia, valortotal, retenciones, valorpago, concepto, banco, cheque, tercero, cuentabanco, estado, pago, tipo_propa, tipo_mov, user) VALUES (?, 0, ?, ?, ?, 0, 0, 0, ?, '', '', '', '', 'R', '', '', '401', ?)",
                [(string) $number, (string) $stored['id_orden'], $date, substr($date, 0, 4), $description, $audit->login],
            );
            Query::execute($this->connection, "DELETE FROM pptoretencionpago WHERE idrecibo = ? AND tipo = 'egreso'", [(string) $number]);
            Query::execute($this->connection, "UPDATE tesoordenpago SET estado = 'S' WHERE id_orden = ? AND tipo_mov = '201'", [(string) $stored['id_orden']]);
            (new ComprobanteStore($this->connection))->addReversal(new ComprobanteKey(self::VOUCHER_TYPE, $number), $date, $description, CabeceraTotals::DebitCredit, $guard);
            (new AuditoriaEgresoLog($this->connection))->record($audit, AuditAction::Reverse, $number);
        });
    }

    /**
     * Annuls an active disbursement as the Anular button of
     * teso-girarcheques-buscar.php did: estado N, the order payable again
     * (estado S) and its voucher annulled. The budget rows and the cheque
     * stay as they were, as in the legacy annulment.
     *
     * @throws InvalidEgreso
     * @throws InvalidComprobanteWrite
     */
    public function annul(int $number, WriteGuard $guard, AuditoriaEgreso $audit): void
    {
        $stored = $this->active($number);
        if (! (new PeriodoCerrado($this->connection))->isOpenFor($guard->userDocument, (string) $stored['fecha'])) {
            throw new InvalidEgreso(self::LOCKED);
        }

        $this->atomically(function () use ($number, $stored, $guard, $audit): void {
            Query::execute($this->connection, "UPDATE tesoegresos SET estado = 'N' WHERE id_egreso = ? AND tipo_mov = '201'", [(string) $number]);
            Query::execute($this->connection, "UPDATE tesoordenpago SET estado = 'S' WHERE id_orden = ? AND tipo_mov = '201'", [(string) $stored['id_orden']]);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            if ((new ComprobanteReader($this->connection))->activeHeaderExists($key)) {
                (new ComprobanteStore($this->connection))->annul($key, $guard);
            }
            (new AuditoriaEgresoLog($this->connection))->record($audit, AuditAction::Annul, $number);
        });
    }

    /**
     * Changes the date (within the same year) and the concept of an active
     * disbursement and of its voucher. New: the legacy screens edited nothing.
     *
     * @throws InvalidEgreso
     * @throws InvalidComprobanteWrite
     */
    public function update(int $number, string $date, string $concept, WriteGuard $guard, AuditoriaEgreso $audit): void
    {
        $stored = $this->active($number);
        $concept = trim($concept);
        $this->assertDate($date);
        if ($concept === '') {
            throw new InvalidEgreso(NuevoEgreso::MISSING_DATA);
        }
        if (mb_strlen($concept) > NuevoEgreso::CONCEPT_LENGTH) {
            throw new InvalidEgreso(NuevoEgreso::CONCEPT_TOO_LONG);
        }
        if (substr($date, 0, 4) !== substr((string) $stored['fecha'], 0, 4)) {
            throw new InvalidEgreso(self::OTHER_YEAR);
        }

        $this->atomically(function () use ($number, $date, $concept, $guard, $audit): void {
            Query::execute($this->connection, "UPDATE tesoegresos SET fecha = ?, concepto = ? WHERE id_egreso = ? AND tipo_mov = '201'", [$date, $concept, (string) $number]);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            if ((new ComprobanteReader($this->connection))->activeHeaderExists($key)) {
                (new ComprobanteStore($this->connection))->updateHeader($key, $date, $concept, $guard);
            }
            (new AuditoriaEgresoLog($this->connection))->record($audit, AuditAction::Edit, $number);
        });
    }

    /**
     * Whether Buscar offers Anular: the disbursement is active and the user
     * may change documents of its date.
     */
    public function canChange(string $status, string $date, string $userDocument): bool
    {
        return $status === 'S' && (new PeriodoCerrado($this->connection))->isOpenFor($userDocument, $date);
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
                $bank = $this->catalog->bankAccount($egreso->bankAccount, $egreso->paymentType);
                if ($bank === null) {
                    throw new InvalidEgreso(self::BANK_NOT_FOUND);
                }

                return new FormaPago($egreso->paymentType, $bank['account'], $bank['number'], $egreso->document);
        }
    }

    /**
     * The movement 201 row of an active disbursement.
     *
     * @return array<string, mixed>
     */
    private function active(int $number): array
    {
        $row = Query::select($this->connection, "SELECT id_orden, fecha, estado FROM tesoegresos WHERE id_egreso = ? AND tipo_mov = '201'", [(string) $number])[0] ?? null;
        if ($row === null) {
            throw new InvalidEgreso("El egreso {$number} no existe.");
        }
        if ($row['estado'] !== 'S') {
            throw new InvalidEgreso(self::NOT_ACTIVE);
        }

        return $row;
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
