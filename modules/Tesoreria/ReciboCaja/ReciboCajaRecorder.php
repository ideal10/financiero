<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Money\Cents;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Query;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use Modules\Tesoreria\Parametros\AjustesRecibo;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;
use mysqli;
use RuntimeException;
use Throwable;

/**
 * Saves a cash receipt as the Guardar button of teso-recibocaja.php did:
 * the receipt (`tesoreciboscaja`), its voucher (type 5, ContabilizacionPredial,
 * ContabilizacionIndustriaComercio or ContabilizacionOtrosRecaudos), its budget
 * execution (`pptorecibocajappto`), its detail (`tesoreciboscaja_det`) and
 * its note, and marks the settlement as paid. The user may put another
 * taxpayer on it (ContribuyenteRecibo): the receipt keeps it and the voucher
 * takes it, the settlement does not change.
 *
 * El recibo también puede recibir más o menos de lo liquidado y repartirse en
 * varias cuentas bancarias (PagoRecibo): `valor` es lo que entró. En AMS se
 * registra siempre el pago de la factura completa, porque no recibe parciales,
 * y aparte lo que entró (AvisoReciboCaja).
 *
 * It writes the same rows as the legacy screen, including what the legacy
 * screen got wrong, so a fix is a deliberate change:
 * - a property tax receipt's number is the one the database gives it;
 * - an industry and commerce receipt may be saved again for the same
 *   settlement (its duplicate check always passed), its voucher and detail
 *   take the number shown on the screen, and its voucher id is written on
 *   every receipt of the settlement;
 * - an other collections receipt's voucher and detail take the highest
 *   number plus one, read before the receipt is inserted;
 * - the note is saved with an empty value and an hour without leading
 *   zeros.
 *
 * What changed: a receipt is only saved with an active settlement, never with
 * a date before the settlement's (ReciboCajaFecha) and, when it is before the
 * last receipt's, only if the user accepted the notice (ReciboCajaAvisoFecha); the
 * number shown on the screen must still be free (the legacy screen silently
 * refused to save until it was reloaded); a failed insert stops the save
 * instead of being skipped. Everything is saved in one transaction, and the
 * voucher goes through ComprobanteStore once its lines are posted: its header
 * totals are the sums of its lines, a voucher without lines or whose lines do
 * not balance is refused, a type 5 number that already has an active voucher
 * is refused, and every receipt (property tax included) keeps the id of its
 * own voucher.
 *
 * Of a property tax document, AMS is asked again before the transaction
 * (DeudaPredial) and its answer is what is collected, whatever the copy here
 * or the screen said. The settlement's row stays locked until the end, so two
 * cash desks cannot collect it at once. What AMS has to know is queued with
 * the receipt and sent after the commit: a receipt that is saved is always
 * told, and one that is not never is.
 */
final class ReciboCajaRecorder
{
    /**
     * The income of the collections still to classify: its concept only has
     * accounts marked N, so a receipt posts nothing for it, and it is saved
     * all the same (it is not checked against the parametrization).
     */
    private const string UNCLASSIFIED_INCOME = 'P64';

    /** El del saldo a favor, que no sale de un concepto: el mismo que usa industria y comercio. */
    private const string COST_CENTER = '01';

    /** Type => table and key of what it collects. */
    private const array SETTLEMENTS = [
        TipoRecibo::IndustryAndCommerce->value => ['tesoindustria', 'id_industria'],
        TipoRecibo::Other->value => ['tesorecaudos', 'id_recaudo'],
    ];

    private readonly CopiaLiquidacion $copy;

    public function __construct(
        private readonly mysqli $connection,
        private readonly ReciboCajaCatalog $catalog,
        private readonly PeriodoCerrado $closedPeriod,
        private readonly DeudaPredial $debt,
        private readonly AvisoReciboCaja $notices,
    ) {
        $this->copy = new CopiaLiquidacion($connection);
    }

    /**
     * @param  string  $userId  the user's ID (`cedulausu`), for the closed period check
     * @param  string  $userNick  the user's nick (`nickusu`), saved on the receipt
     * @param  string  $userName  the user's name (`usuario`), saved on the note
     * @param  CobroRecibo|null  $fee  the charge per receipt the screen loaded; that of the current year when null
     *
     * @throws InvalidReciboCaja
     */
    public function record(ReciboCaja $receipt, string $userId, string $userNick, string $userName, ?CobroRecibo $fee = null, ?AuditContext $audit = null): ReciboGuardado
    {
        if (! $this->closedPeriod->isOpenFor($userId, $receipt->date)) {
            throw new InvalidReciboCaja('No Tiene los Permisos para Modificar este Documento');
        }
        if ($this->catalog->exists($receipt->screenNumber)) {
            throw new InvalidReciboCaja("El recibo {$receipt->screenNumber} ya existe; se asignó el siguiente número, guarde de nuevo.");
        }

        OrigenRecibo::ensureColumns($this->connection);
        $document = null;
        if ($receipt->type === TipoRecibo::PropertyTax) {
            $this->debt->ensureSchema();
            $document = $this->debt->confirm($receipt->settlement);
        }
        $this->connection->begin_transaction();
        try {
            $number = $this->save($receipt, $document, $userId, $userNick, $userName, $fee, $audit);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return new ReciboGuardado($number, $document === null ? '' : $this->notices->tellCollected($number, (string) $document->type, $document->consecutive));
    }

    /**
     * Lo que quedaría al guardar, con las mismas reglas y sin escribir nada:
     * la liquidación, el presupuesto, el comprobante y, si no se puede guardar,
     * por qué. Sin caja ni cuenta el comprobante queda vacío, porque solo se
     * sabría la mitad.
     *
     * @param  ReciboCaja  $receipt  ver ReciboCaja::draft()
     * @return array{settlement: LiquidacionReciboCaja, budget: list<array{account: string, source: string, section: string, medium: string, expenseValidity: string, value: string}>, voucher: list<ComprobanteLine>, error: string}
     *
     * @throws InvalidReciboCaja si no hay una liquidación activa con ese número
     */
    public function preview(ReciboCaja $receipt, ?CobroRecibo $fee = null): array
    {
        $fee ??= $this->catalog->receiptFee(date('Y'));
        $settlement = $this->activeSettlement($receipt, $fee);
        $ledger = new ReciboCajaQueries($this->connection, isDraft: true);
        $error = '';
        try {
            $account = $receipt->mode === '' ? '' : $this->destination($receipt)['account'];
            $this->refuseUnsavable($ledger, $settlement, $fee, $receipt->date);
            $payment = $this->payment($receipt, $settlement);
            $this->post($ledger, $this->context($receipt, $this->taxpayer($receipt, $settlement) ?: $settlement->thirdParty, $account, '0'), $receipt, $settlement, $fee, $payment);
            $lines = $ledger->voucherLines();
            if ($lines === [] || ! ComprobanteChangeRules::isBalanced($lines)) {
                $error = $lines === [] ? 'Estos ingresos no tienen cuentas contables para la fecha: revise su concepto en la programación contable.' : ComprobanteChangeRules::UNBALANCED;
            }
        } catch (InvalidReciboCaja $e) {
            $error = $e->getMessage();
        }

        return [
            'settlement' => $settlement,
            'budget' => $ledger->budgetLines(),
            'voucher' => $receipt->mode === '' ? [] : $ledger->voucherLines(),
            'error' => $error,
        ];
    }

    /**
     * @param  DocumentoPredial|null  $document  what AMS says is owed, for property tax
     */
    private function save(ReciboCaja $receipt, ?DocumentoPredial $document, string $userId, string $userNick, string $userName, ?CobroRecibo $fee, ?AuditContext $audit): int
    {
        $this->holdSettlement($receipt, $document);
        $fee ??= $this->catalog->receiptFee(date('Y'));
        $settlement = $this->activeSettlement($receipt, $fee);
        ReciboCajaFecha::assertNotBefore($settlement->number, $settlement->date, $receipt->date);
        $dateNotice = (new ReciboCajaAvisoFecha($this->connection))->answer($receipt->date, $receipt->acceptedNotice);

        $taxpayer = $this->taxpayer($receipt, $settlement);
        $concept = $receipt->concept !== '' ? $receipt->concept : $settlement->concept;
        ['account' => $debitAccount, 'cash_box' => $cashBoxName] = $this->destination($receipt);
        $isBank = $receipt->mode === ReciboCaja::BANK;
        $cashAccount = $isBank ? '' : $debitAccount;
        $bankAccount = $isBank ? $debitAccount : '';

        $ledger = new ReciboCajaQueries($this->connection);
        $payment = $this->payment($receipt, $settlement);
        $total = $settlement->total();
        $value = $payment->kind === '' ? ReciboCajaQueries::text($total) : Cents::toString($payment->received);
        $header = fn (string $number): ContabilizacionContext => $this->context($receipt, $taxpayer ?: $settlement->thirdParty, $debitAccount, $number);
        $receiptRow = fn (int|string $voucherId, string $movement): array => [
            $voucherId, $receipt->date, $receipt->fiscalYear, $settlement->number, $receipt->mode, $cashAccount, $bankAccount,
            $value, $receipt->type->value, $concept, $userNick, $movement, $taxpayer,
        ];
        $guard = WriteGuard::forUser($this->closedPeriod, $userId);

        $this->refuseUnsavable($ledger, $settlement, $fee, $receipt->date);
        switch ($receipt->type) {
            case TipoRecibo::PropertyTax:
                try {
                    $number = (string) $this->insertReceipt($ledger, $receiptRow('0', ''));
                } catch (RuntimeException $e) {
                    throw new InvalidReciboCaja("No se pudo guardar el recibo de caja: {$e->getMessage()}");
                }
                $this->copy->mark((int) $settlement->number, 'P');
                $context = $header($number);
                $lines = $this->post($ledger, $context, $receipt, $settlement, $fee, $payment);
                $voucherId = $this->writeVoucher($ledger, $context, $concept, $guard);
                $ledger->update('UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recibos = ?', [$voucherId, $number]);
                break;

            case TipoRecibo::IndustryAndCommerce:
                $number = $this->nextNumber($ledger);
                try {
                    $this->insertReceipt($ledger, $receiptRow(0, ''), $number);
                } catch (RuntimeException $e) {
                    throw new InvalidReciboCaja("No se pudo guardar el recibo de caja: {$e->getMessage()}");
                }
                $context = $header($number);
                $ledger->update(
                    $settlement->installment == $settlement->installments
                        ? "UPDATE tesoindustria SET estado = 'P', pagos = ? WHERE id_industria = ?"
                        : 'UPDATE tesoindustria SET pagos = ? WHERE id_industria = ?',
                    [$settlement->installment, $settlement->number],
                );
                $lines = $this->post($ledger, $context, $receipt, $settlement, $fee, $payment);
                $voucherId = $this->writeVoucher($ledger, $context, $concept, $guard);
                $ledger->update("UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recaudo = ? AND tipo = '2'", [$voucherId, $settlement->number]);
                break;

            case TipoRecibo::Other:
                $number = $this->nextNumber($ledger);
                $context = $header($number);
                $lines = $this->post($ledger, $context, $receipt, $settlement, $fee, $payment);
                $voucherId = $this->writeVoucher($ledger, $context, $concept, $guard);
                try {
                    $this->insertReceipt($ledger, $receiptRow($voucherId, '101'), $number);
                } catch (RuntimeException $e) {
                    throw new InvalidReciboCaja("No se pudo ejecutar la peticion: {$e->getMessage()}");
                }
                $ledger->update("UPDATE tesorecaudos SET estado = 'P' WHERE id_recaudo = ?", [$settlement->number]);
                break;
        }

        $ledger->saveBudget($context);
        $this->savePayment($ledger, $payment, $number);
        OrigenRecibo::ofDesk($receipt->type, $settlement->number, $document?->type)->save($this->connection, (int) $number);
        foreach ($lines as $line) {
            $ledger->insert("INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (?, ?, ?, 'S')", [$number, $line->code, $line->value]);
        }
        if ($receipt->note !== '') {
            $ledger->insert(
                "INSERT INTO teso_notasrevelaciones (hora, fecha, usuario, modulo, tipo_documento, numero_documento, valor_total_transaccion, nota)
                 VALUES (?, ?, ?, 'teso', '5', ?, '', ?)",
                [date('G').':'.(int) date('i'), $receipt->date, $userName, $number, $receipt->note],
            );
        }

        if ($audit !== null) {
            (new AuditLog($this->connection))->record(ReciboCajaAudit::created($audit, (int) $number, $receipt, $settlement, $concept, $debitAccount, $lines, $cashBoxName, $dateNotice, $taxpayer === '' ? '' : (new ContribuyenteRecibo($this->connection))->label($taxpayer), $payment));
        }

        if ($document !== null) {
            $this->notices->collected((int) $number, $document, $payment, $fee->applies ? Cents::nearest($fee->value) : 0, $receipt->date, $userId, $audit?->ipAddress ?? '');
        }

        return (int) $number;
    }

    /**
     * Locks what the receipt collects until the transaction ends and, for
     * property tax, puts what AMS answered in the copy, which everything else
     * reads. It goes first, so what is read later is what others left.
     */
    private function holdSettlement(ReciboCaja $receipt, ?DocumentoPredial $document): void
    {
        if ($document !== null) {
            $this->copy->write($document);

            return;
        }
        [$table, $key] = self::SETTLEMENTS[$receipt->type->value];
        Query::select($this->connection, "SELECT 1 FROM {$table} WHERE {$key} = ? FOR UPDATE", [$receipt->settlement]);
    }

    /**
     * @throws InvalidReciboCaja
     */
    private function activeSettlement(ReciboCaja $receipt, CobroRecibo $fee): LiquidacionReciboCaja
    {
        $settlement = $this->catalog->settlement($receipt->type, $receipt->settlement, $receipt->fiscalYear, $fee);
        if (! $settlement->found) {
            throw new InvalidReciboCaja("No hay una liquidación activa número {$receipt->settlement}.");
        }

        return $settlement;
    }

    /**
     * La cuenta contable en que entra el dinero, y el nombre de la caja si fue
     * en efectivo.
     *
     * @return array{account: string, cash_box: string}
     *
     * @throws InvalidReciboCaja si la caja no existe o está inactiva
     */
    private function destination(ReciboCaja $receipt): array
    {
        if ($receipt->mode === ReciboCaja::BANK) {
            return ['account' => $this->catalog->bankAccount($receipt->bankAccountNumber), 'cash_box' => ''];
        }
        $cashBox = $this->catalog->cashBox($receipt->cashBox);

        return ['account' => $cashBox->account, 'cash_box' => $cashBox->name];
    }

    /**
     * El documento del contribuyente que se le puso al recibo, '' si es el de la
     * liquidación.
     *
     * @throws InvalidReciboCaja si no existe o está inactivo
     */
    private function taxpayer(ReciboCaja $receipt, LiquidacionReciboCaja $settlement): string
    {
        if ($receipt->thirdParty === '' || $receipt->thirdParty === $settlement->thirdParty) {
            return '';
        }

        return (new ContribuyenteRecibo($this->connection))->active($receipt->thirdParty);
    }

    private function context(ReciboCaja $receipt, string $thirdParty, string $debitAccount, string $number): ContabilizacionContext
    {
        return new ContabilizacionContext(
            $number,
            $receipt->date,
            $receipt->fiscalYear,
            $thirdParty,
            $debitAccount,
            $receipt->mode,
            $this->catalog->defaultBudgetSection(),
        );
    }

    /**
     * Pasa al libro las líneas del comprobante y del presupuesto del tipo de
     * recaudo, y les aplica la diferencia y las cuentas con que se pagó.
     *
     * @return list<ReciboCajaLine> el detalle con que se guarda el recibo
     */
    private function post(ReciboCajaQueries $ledger, ContabilizacionContext $context, ReciboCaja $receipt, LiquidacionReciboCaja $settlement, CobroRecibo $fee, PagoRecibo $payment): array
    {
        $lines = $this->postSettlement($ledger, $context, $receipt, $settlement, $fee);
        if ($payment->kind === PagoRecibo::SHORT) {
            $ledger->scaleBudget($payment->received / 100, (float) $settlement->total());
        } elseif ($payment->kind === PagoRecibo::EXCESS) {
            $lines = $this->postExcess($ledger, $context, $receipt, $payment, $lines);
        }
        // Sin saber dónde entró no hay nada que repartir: es la vista previa.
        if ($context->debitAccount !== '') {
            $ledger->replaceVoucherLines($payment->distribute($ledger->voucherLines(), $context->debitAccount));
        }

        return $lines;
    }

    /**
     * El mayor valor. Como ingreso no tiene liquidación que lo haya causado, así
     * que se acredita la cuenta crédito de su concepto (la del ingreso) y no la
     * marcada como débito, que es la cuenta por cobrar que cancelan los demás:
     * igual que el cobro por recibo.
     *
     * @param  list<ReciboCajaLine>  $lines
     * @return list<ReciboCajaLine>  con el ingreso, si lo es
     */
    private function postExcess(ReciboCajaQueries $ledger, ContabilizacionContext $context, ReciboCaja $receipt, PagoRecibo $payment, array $lines): array
    {
        $value = Cents::toString($payment->difference);
        if ($payment->income === '') {
            $ledger->voucherLine($context, $payment->account, self::COST_CENTER, 'Saldo a favor por mayor valor pagado', '0', $value);
            $ledger->voucherLine($context, $context->debitAccount, self::COST_CENTER, 'Saldo a favor por mayor valor pagado', $value, '0');

            return $lines;
        }
        $excess = new ReciboCajaLine($payment->income, $this->catalog->incomeName($payment->income), $value);
        $asCharge = new CobroRecibo($payment->income, $value, true);
        $this->refuseUnparametrized([$excess], $asCharge, $receipt->date);
        (new ContabilizacionOtrosRecaudos($ledger))->post($context, [$excess], $asCharge);

        // En predial va de primero: los informes quitan la última línea, que se guarda repetida.
        return $receipt->type === TipoRecibo::PropertyTax ? [$excess, ...$lines] : [...$lines, $excess];
    }

    /**
     * @throws InvalidReciboCaja
     */
    private function payment(ReciboCaja $receipt, LiquidacionReciboCaja $settlement): PagoRecibo
    {
        $payment = PagoRecibo::of($receipt, (float) $settlement->total(), AjustesRecibo::load($this->connection), $this->catalog->bankAccount(...));
        // Sus documentos son de pesos enteros, y AMS recibe así lo que entró.
        if ($receipt->type === TipoRecibo::PropertyTax && $payment->received % 100 !== 0) {
            throw new InvalidReciboCaja('El predial se recauda en pesos enteros: escriba lo recibido sin centavos.');
        }

        return $payment;
    }

    private function savePayment(ReciboCajaQueries $ledger, PagoRecibo $payment, string $number): void
    {
        if ($payment->kind !== '') {
            $ledger->update(
                'UPDATE tesoreciboscaja SET ajuste_tipo = ?, ajuste_valor = ?, ajuste_ingreso = ?, ajuste_cuenta = ? WHERE id_recibos = ?',
                [$payment->kind, Cents::toString($payment->difference), $payment->income, $payment->account, $number],
            );
        }
        foreach ($payment->accounts as $index => $account) {
            $ledger->insert(
                'INSERT INTO '.CuentaRecaudo::TABLE.' (id_recibo, orden, cuenta, numero, valor) VALUES (?, ?, ?, ?, ?)',
                [$number, $index + 1, $account->account, $account->number, ReciboCajaQueries::text($account->value)],
            );
        }
    }

    /**
     * @return list<ReciboCajaLine>
     */
    private function postSettlement(ReciboCajaQueries $ledger, ContabilizacionContext $context, ReciboCaja $receipt, LiquidacionReciboCaja $settlement, CobroRecibo $fee): array
    {
        $lines = $settlement->lines;
        switch ($receipt->type) {
            case TipoRecibo::PropertyTax:
                $posting = new ContabilizacionPredial($ledger, $this->catalog, $this->catalog->chargesEnvironmentalSurcharge());

                return [...$lines, ...$posting->post($context, $settlement->number, $fee, $lines)];
            case TipoRecibo::IndustryAndCommerce:
                (new ContabilizacionIndustriaComercio($ledger))->post($context, $settlement->number, $lines, $settlement->value, $receipt->bankAccountNumber);

                return $lines;
            case TipoRecibo::Other:
                (new ContabilizacionOtrosRecaudos($ledger))->post($context, $lines, $fee);

                return $lines;
        }
    }

    /**
     * Lo que impide guardar el recibo de una liquidación activa. Industria y
     * comercio no revisa nada: se recauda por cuotas, con un recibo cada una.
     *
     * @throws InvalidReciboCaja
     */
    private function refuseUnsavable(ReciboCajaQueries $ledger, LiquidacionReciboCaja $settlement, CobroRecibo $fee, string $date): void
    {
        if ($settlement->type === TipoRecibo::PropertyTax) {
            if ($this->copy->isCollected((int) $settlement->number)) {
                throw new InvalidReciboCaja('Ya Existe un Recibo de Caja para esta Liquidacion Predial');
            }
        } elseif ($settlement->type === TipoRecibo::Other) {
            $this->refuseUnparametrized($settlement->lines, $fee, $date);
            $this->refuseDuplicate($ledger, $settlement);
        }
    }

    /**
     * Refuses an other collections receipt whose income cannot be posted as
     * parametrized (`tesoingresos`): without lines, with a percentage that
     * does not add up, a concept without the account the receipt posts
     * (debit mark S, N for the charge per receipt) or a budget line without
     * account, source or classifier. Posting it would leave out an accounting
     * entry or a budget row without a word.
     *
     * @param  list<ReciboCajaLine>  $lines
     *
     * @throws InvalidReciboCaja
     */
    private function refuseUnparametrized(array $lines, CobroRecibo $fee, string $date): void
    {
        $check = IngresoParametrizacionCheck::forMysqli($this->connection);
        $feeCode = $fee->applies ? $fee->incomeCode : null;
        $codes = array_values(array_unique(array_filter(
            array_map(static fn (ReciboCajaLine $line): string => $line->code, $lines),
            static fn (string $code): bool => $code !== self::UNCLASSIFIED_INCOME,
        )));
        foreach ([
            [AccountMark::DebitYes, array_values(array_filter($codes, static fn (string $code): bool => $code !== $feeCode))],
            [AccountMark::DebitNo, array_values(array_filter($codes, static fn (string $code): bool => $code === $feeCode))],
        ] as [$mark, $group]) {
            $refusal = $group === [] ? null : $check->refusal($group, $mark, true, $date);
            if ($refusal !== null) {
                throw new InvalidReciboCaja($refusal);
            }
        }
    }

    /**
     * Refuses an other collections receipt when the settlement already has an
     * active one.
     */
    private function refuseDuplicate(ReciboCajaQueries $ledger, LiquidacionReciboCaja $settlement): void
    {
        $count = $ledger->select("SELECT COUNT(*) AS recibos FROM tesoreciboscaja WHERE id_recaudo = ? AND tipo = ? AND estado = 'S'", [$settlement->number, $settlement->type->value])[0]['recibos'] ?? 0;
        if ((int) $count !== 0) {
            throw new InvalidReciboCaja('Ya Existe un Recibo de Caja para esta Liquidación');
        }
    }

    /**
     * The industry and other collections number: the highest plus one, as the
     * screen showed it. The legacy pages booked the voucher and the detail
     * under it but let the row take the table's AUTO_INCREMENT, which split
     * the receipt in two numbers once the counter ran ahead of MAX + 1; the
     * row now takes this number too.
     */
    private function nextNumber(ReciboCajaQueries $ledger): string
    {
        $highest = $ledger->select('SELECT MAX(CONVERT(id_recibos, SIGNED INTEGER)) AS maximo FROM tesoreciboscaja')[0]['maximo'] ?? null;

        return (string) ((int) $highest + 1);
    }

    /**
     * @param  list<int|string>  $row  id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, tipo, descripcion, usuario, tipo_mov, contribuyente
     * @param  string|null  $number  the receipt's number; the table's AUTO_INCREMENT when null (property tax)
     * @return int the receipt's id
     */
    private function insertReceipt(ReciboCajaQueries $ledger, array $row, ?string $number = null): int
    {
        if ($number !== null) {
            $ledger->insert(
                "INSERT INTO tesoreciboscaja (id_recibos, id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov, contribuyente)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?, ?, ?, ?)",
                [$number, ...$row],
            );

            return (int) $number;
        }

        return $ledger->insert(
            "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov, contribuyente)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?, ?, ?, ?)",
            $row,
        );
    }

    /**
     * Writes the voucher with the lines posted to the ledger: zero total,
     * the sums of its lines as debit and credit.
     *
     * @return int the voucher's id
     *
     * @throws InvalidReciboCaja when the voucher store refuses it
     */
    private function writeVoucher(ReciboCajaQueries $ledger, ContabilizacionContext $context, string $concept, WriteGuard $guard): int
    {
        try {
            return (new ComprobanteStore($this->connection))->create(
                ContabilizacionContext::VOUCHER_TYPE,
                (int) $context->number,
                $context->date,
                $concept,
                $ledger->voucherLines(),
                CabeceraTotals::DebitCredit,
                $guard,
            )->headerId;
        } catch (InvalidComprobanteWrite $e) {
            throw new InvalidReciboCaja($e->getMessage());
        }
    }
}
