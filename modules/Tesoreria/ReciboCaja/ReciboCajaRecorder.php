<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use AMS\ApiException;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditContext;
use App\Audit\AuditLog;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use Closure;
use mysqli;
use RuntimeException;
use Throwable;

/**
 * Saves a cash receipt as the Guardar button of teso-recibocaja.php did:
 * the receipt (`tesoreciboscaja`), its voucher (type 5, ContabilizacionPredial,
 * ContabilizacionIndustriaComercio or ContabilizacionOtrosRecaudos), its budget
 * execution (`pptorecibocajappto`), its detail (`tesoreciboscaja_det`) and
 * its note, and marks the settlement as paid.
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
 * What changed: a receipt is only saved with an active settlement, and the
 * number shown on the screen must still be free (the legacy screen silently
 * refused to save until it was reloaded); a failed insert stops the save
 * instead of being skipped. Everything is saved in one transaction, and the
 * voucher goes through ComprobanteStore once its lines are posted: its header
 * totals are the sums of its lines, a voucher without lines or whose lines do
 * not balance is refused, a type 5 number that already has an active voucher
 * is refused, and every receipt (property tax included) keeps the id of its
 * own voucher. A property tax receipt is recorded in AMS last, right before
 * the commit, so a receipt that cannot be saved is never paid in AMS, and a
 * payment AMS refuses leaves nothing saved.
 */
final class ReciboCajaRecorder
{
    /**
     * The income of the collections still to classify: its concept only has
     * accounts marked N, so a receipt posts nothing for it, and it is saved
     * all the same (it is not checked against the parametrization).
     */
    private const string UNCLASSIFIED_INCOME = 'P64';

    /**
     * @param  Closure(string, int): mixed  $recordPropertyTaxPayment  records the payment of a property tax settlement in AMS (amount, settlement); throws ApiException when AMS refuses it
     */
    public function __construct(
        private readonly mysqli $connection,
        private readonly ReciboCajaCatalog $catalog,
        private readonly PeriodoCerrado $closedPeriod,
        private readonly Closure $recordPropertyTaxPayment,
    ) {
    }

    /**
     * @param  string  $userId  the user's ID (`cedulausu`), for the closed period check
     * @param  string  $userNick  the user's nick (`nickusu`), saved on the receipt
     * @param  string  $userName  the user's name (`usuario`), saved on the note
     * @param  CobroRecibo|null  $fee  the charge per receipt the screen loaded; that of the current year when null
     * @return int the receipt's number
     *
     * @throws InvalidReciboCaja
     */
    public function record(ReciboCaja $receipt, string $userId, string $userNick, string $userName, ?CobroRecibo $fee = null, ?AuditContext $audit = null): int
    {
        if (! $this->closedPeriod->isOpenFor($userId, $receipt->date)) {
            throw new InvalidReciboCaja('No Tiene los Permisos para Modificar este Documento');
        }
        if ($this->catalog->exists($receipt->screenNumber)) {
            throw new InvalidReciboCaja("El recibo {$receipt->screenNumber} ya existe; se asignó el siguiente número, guarde de nuevo.");
        }

        $this->connection->begin_transaction();
        try {
            $number = $this->save($receipt, $userId, $userNick, $userName, $fee, $audit);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $number;
    }

    private function save(ReciboCaja $receipt, string $userId, string $userNick, string $userName, ?CobroRecibo $fee, ?AuditContext $audit): int
    {
        $fee ??= $this->catalog->receiptFee(date('Y'));
        $settlement = $this->catalog->settlement($receipt->type, $receipt->settlement, $receipt->fiscalYear, $fee);
        if (! $settlement->found) {
            throw new InvalidReciboCaja("No hay una liquidación activa número {$receipt->settlement}.");
        }

        $concept = $receipt->concept !== '' ? $receipt->concept : $settlement->concept;
        if ($receipt->mode === ReciboCaja::BANK) {
            $cashBoxName = '';
            $cashAccount = '';
            $bankAccount = $this->catalog->bankAccount($receipt->bankAccountNumber);
            $debitAccount = $bankAccount;
        } else {
            $cashBox = $this->catalog->cashBox($receipt->cashBox);
            $cashBoxName = $cashBox->name;
            $cashAccount = $cashBox->account;
            $bankAccount = '';
            $debitAccount = $cashAccount;
        }

        $ledger = new ReciboCajaQueries($this->connection);
        $total = $settlement->total();
        $header = fn (string $number): ContabilizacionContext => new ContabilizacionContext(
            $number,
            $receipt->date,
            $receipt->fiscalYear,
            $settlement->thirdParty,
            $debitAccount,
            $receipt->mode,
            $this->catalog->defaultBudgetSection(),
        );
        $receiptRow = fn (int|string $voucherId, string $movement): array => [
            $voucherId, $receipt->date, $receipt->fiscalYear, $settlement->number, $receipt->mode, $cashAccount, $bankAccount,
            ReciboCajaQueries::text($total), $receipt->type->value, $concept, $userNick, $movement,
        ];
        $lines = $settlement->lines;
        $guard = WriteGuard::forUser($this->closedPeriod, $userId);

        switch ($receipt->type) {
            case TipoRecibo::PropertyTax:
                $this->refuseDuplicate($ledger, $settlement, 'Ya Existe un Recibo de Caja para esta Liquidacion Predial');
                try {
                    $number = (string) $this->insertReceipt($ledger, $receiptRow('0', ''));
                } catch (RuntimeException $e) {
                    throw new InvalidReciboCaja("No se pudo guardar el recibo de caja: {$e->getMessage()}");
                }
                $ledger->update("UPDATE tesoliquidapredial SET estado = 'P' WHERE idpredial = ?", [$settlement->number]);
                $this->markYearsPaid($ledger, $settlement->number);
                $context = $header($number);
                $posting = new ContabilizacionPredial($ledger, $this->catalog, $this->catalog->chargesEnvironmentalSurcharge());
                $lines = [...$lines, ...$posting->post($context, $settlement->number, $fee, $settlement->lines)];
                $this->markYearsPaid($ledger, $settlement->number);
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
                (new ContabilizacionIndustriaComercio($ledger))->post($context, $settlement->number, $lines, $settlement->value, $receipt->bankAccountNumber);
                $voucherId = $this->writeVoucher($ledger, $context, $concept, $guard);
                $ledger->update("UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recaudo = ? AND tipo = '2'", [$voucherId, $settlement->number]);
                break;

            case TipoRecibo::Other:
                $this->refuseUnparametrized($lines, $fee, $receipt->date);
                $this->refuseDuplicate($ledger, $settlement, 'Ya Existe un Recibo de Caja para esta Liquidación');
                $number = $this->nextNumber($ledger);
                $context = $header($number);
                (new ContabilizacionOtrosRecaudos($ledger))->post($context, $lines, $fee);
                $voucherId = $this->writeVoucher($ledger, $context, $concept, $guard);
                try {
                    $this->insertReceipt($ledger, $receiptRow($voucherId, '101'), $number);
                } catch (RuntimeException $e) {
                    throw new InvalidReciboCaja("No se pudo ejecutar la peticion: {$e->getMessage()}");
                }
                $ledger->update("UPDATE tesorecaudos SET estado = 'P' WHERE id_recaudo = ?", [$settlement->number]);
                break;
        }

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
            (new AuditLog($this->connection))->record(ReciboCajaAudit::created($audit, (int) $number, $receipt, $settlement, $concept, $debitAccount, $lines, $cashBoxName));
        }

        if ($receipt->type === TipoRecibo::PropertyTax) {
            try {
                ($this->recordPropertyTaxPayment)(ReciboCajaQueries::text($total), (int) $settlement->number);
            } catch (ApiException) {
                throw new InvalidReciboCaja('No se pudo registrar el recibo de pago en AMS, intente de nuevo.');
            }
        }

        return (int) $number;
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
     * Refuses a property tax or other collections receipt when the
     * settlement already has an active one of its type.
     */
    private function refuseDuplicate(ReciboCajaQueries $ledger, LiquidacionReciboCaja $settlement, string $message): void
    {
        $count = $ledger->select("SELECT COUNT(*) AS recibos FROM tesoreciboscaja WHERE id_recaudo = ? AND tipo = ? AND estado = 'S'", [$settlement->number, $settlement->type->value])[0]['recibos'] ?? 0;
        if ((int) $count !== 0) {
            throw new InvalidReciboCaja($message);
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
     * @param  list<int|string>  $row  id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, tipo, descripcion, usuario, tipo_mov
     * @param  string|null  $number  the receipt's number; the table's AUTO_INCREMENT when null (property tax)
     * @return int the receipt's id
     */
    private function insertReceipt(ReciboCajaQueries $ledger, array $row, ?string $number = null): int
    {
        if ($number !== null) {
            $ledger->insert(
                "INSERT INTO tesoreciboscaja (id_recibos, id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?, ?, ?)",
                [$number, ...$row],
            );

            return (int) $number;
        }

        return $ledger->insert(
            "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?, ?, ?)",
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

    /**
     * Marks every year of a property tax settlement as paid in the property's
     * assessments.
     */
    private function markYearsPaid(ReciboCajaQueries $ledger, string $settlement): void
    {
        foreach ($ledger->select('SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial = ?', [$settlement]) as $year) {
            $ledger->update(
                "UPDATE tesoprediosavaluos SET pago = 'S' WHERE codigocatastral = (SELECT codigocatastral FROM tesoliquidapredial WHERE idpredial = ?) AND vigencia = ?",
                [$settlement, (string) $year['vigliquidada']],
            );
        }
    }
}
