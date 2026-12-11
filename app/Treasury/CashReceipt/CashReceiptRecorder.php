<?php

declare(strict_types=1);

namespace App\Treasury\CashReceipt;

use AMS\ApiException;
use App\Accounting\ClosedPeriod;
use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Treasury\BankChange\ReceiptType;
use Closure;
use mysqli;
use RuntimeException;

/**
 * Saves a cash receipt as the Guardar button of teso-recibocaja.php did:
 * the receipt (`tesoreciboscaja`), its voucher (type 5, PropertyTaxPosting,
 * IndustryAndCommercePosting or OtherCollectionPosting), its budget
 * execution (`pptorecibocajappto`), its detail (`tesoreciboscaja_det`) and
 * its note, and marks the settlement as paid.
 *
 * It writes the same rows as the legacy screen, including what the legacy
 * screen got wrong, so a fix is a deliberate change:
 * - there is no transaction;
 * - a property tax receipt is first recorded in AMS, and its number is the
 *   one the database gives it, and its voucher id ends up as described in
 *   PropertyTaxPosting;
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
 * instead of being skipped.
 */
final class CashReceiptRecorder
{
    /**
     * @param  Closure(string, int): mixed  $recordPropertyTaxPayment  records the payment of a property tax settlement in AMS (amount, settlement); throws ApiException when AMS refuses it
     */
    public function __construct(
        private readonly mysqli $connection,
        private readonly CashReceiptCatalog $catalog,
        private readonly ClosedPeriod $closedPeriod,
        private readonly Closure $recordPropertyTaxPayment,
    ) {
    }

    /**
     * @param  string  $userId  the user's ID (`cedulausu`), for the closed period check
     * @param  string  $userNick  the user's nick (`nickusu`), saved on the receipt
     * @param  string  $userName  the user's name (`usuario`), saved on the note
     * @param  ReceiptFee|null  $fee  the charge per receipt the screen loaded; that of the current year when null
     * @return int the receipt's number
     *
     * @throws InvalidCashReceipt
     */
    public function record(CashReceipt $receipt, string $userId, string $userNick, string $userName, ?ReceiptFee $fee = null, ?AuditContext $audit = null): int
    {
        if (! $this->closedPeriod->isOpenFor($userId, $receipt->date)) {
            throw new InvalidCashReceipt('No Tiene los Permisos para Modificar este Documento');
        }
        if ($this->catalog->exists($receipt->screenNumber)) {
            throw new InvalidCashReceipt("El recibo {$receipt->screenNumber} ya existe; se asignó el siguiente número, guarde de nuevo.");
        }

        $fee ??= $this->catalog->receiptFee(date('Y'));
        $settlement = $this->catalog->settlement($receipt->type, $receipt->settlement, $receipt->fiscalYear, $fee);
        if (! $settlement->found) {
            throw new InvalidCashReceipt("No hay una liquidación activa número {$receipt->settlement}.");
        }

        $concept = $receipt->concept !== '' ? $receipt->concept : $settlement->concept;
        if ($receipt->mode === CashReceipt::BANK) {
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

        $ledger = new CashReceiptLedger($this->connection);
        $total = $settlement->total();
        $header = fn (string $number): PostingContext => new PostingContext(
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
            CashReceiptLedger::text($total), $receipt->type->value, $concept, $userNick, $movement,
        ];
        $lines = $settlement->lines;

        switch ($receipt->type) {
            case ReceiptType::PropertyTax:
                $this->refuseDuplicate($ledger, $settlement, 'Ya Existe un Recibo de Caja para esta Liquidacion Predial');
                try {
                    ($this->recordPropertyTaxPayment)(CashReceiptLedger::text($total), (int) $settlement->number);
                } catch (ApiException) {
                    throw new InvalidCashReceipt('No se pudo registrar el recibo de pago en AMS, intente de nuevo.');
                }
                try {
                    $number = (string) $this->insertReceipt($ledger, $receiptRow('0', ''));
                } catch (RuntimeException $e) {
                    throw new InvalidCashReceipt("El pago SI quedó registrado en AMS, pero no se pudo guardar el recibo de caja local: {$e->getMessage()}. Reporte este error para reconciliar manualmente.");
                }
                $ledger->update("UPDATE tesoliquidapredial SET estado = 'P' WHERE idpredial = ?", [$settlement->number]);
                $this->markYearsPaid($ledger, $settlement->number);
                $context = $header($number);
                $this->voucherHeader($ledger, $context, $concept, $total);
                $posting = new PropertyTaxPosting($ledger, $this->catalog, $this->catalog->chargesEnvironmentalSurcharge());
                $lines = [...$lines, ...$posting->post($context, $settlement->number, $fee, $settlement->lines)];
                $this->markYearsPaid($ledger, $settlement->number);
                break;

            case ReceiptType::IndustryAndCommerce:
                try {
                    $this->insertReceipt($ledger, $receiptRow(0, ''));
                } catch (RuntimeException $e) {
                    throw new InvalidCashReceipt("No se pudo guardar el recibo de caja: {$e->getMessage()}");
                }
                $number = $receipt->screenNumber;
                $context = $header($number);
                $voucherId = $this->voucherHeader($ledger, $context, $concept, $total);
                $ledger->update("UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recaudo = ? AND tipo = '2'", [$voucherId, $settlement->number]);
                $ledger->update(
                    $settlement->installment == $settlement->installments
                        ? "UPDATE tesoindustria SET estado = 'P', pagos = ? WHERE id_industria = ?"
                        : 'UPDATE tesoindustria SET pagos = ? WHERE id_industria = ?',
                    [$settlement->installment, $settlement->number],
                );
                (new IndustryAndCommercePosting($ledger))->post($context, $settlement->number, $lines, $settlement->value, $receipt->bankAccountNumber);
                break;

            case ReceiptType::Other:
                $this->refuseDuplicate($ledger, $settlement, 'Ya Existe un Recibo de Caja para esta Liquidación');
                $highest = $ledger->select('SELECT MAX(id_recibos) AS maximo FROM tesoreciboscaja')[0]['maximo'] ?? null;
                $number = (string) ((int) $highest + 1);
                $context = $header($number);
                $voucherId = $this->voucherHeader($ledger, $context, $concept, $total);
                (new OtherCollectionPosting($ledger))->post($context, $lines, $fee);
                try {
                    $this->insertReceipt($ledger, $receiptRow($voucherId, '101'));
                } catch (RuntimeException $e) {
                    throw new InvalidCashReceipt("No se pudo ejecutar la peticion: {$e->getMessage()}");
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
            (new AuditLog($this->connection))->record(CashReceiptAudit::created($audit, (int) $number, $receipt, $settlement, $concept, $debitAccount, $lines, $cashBoxName));
        }

        return (int) $number;
    }

    /**
     * Refuses a property tax or other collections receipt when the
     * settlement already has an active one of its type.
     */
    private function refuseDuplicate(CashReceiptLedger $ledger, CashReceiptSettlement $settlement, string $message): void
    {
        $count = $ledger->select("SELECT COUNT(*) AS recibos FROM tesoreciboscaja WHERE id_recaudo = ? AND tipo = ? AND estado = 'S'", [$settlement->number, $settlement->type->value])[0]['recibos'] ?? 0;
        if ((int) $count !== 0) {
            throw new InvalidCashReceipt($message);
        }
    }

    /**
     * @param  list<int|string>  $row  id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, tipo, descripcion, usuario, tipo_mov
     * @return int the receipt's id
     */
    private function insertReceipt(CashReceiptLedger $ledger, array $row): int
    {
        return $ledger->insert(
            "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?, ?, ?)",
            $row,
        );
    }

    /**
     * The voucher's header: zero total, the receipt's total as debit and
     * credit.
     *
     * @return int the voucher's id
     */
    private function voucherHeader(CashReceiptLedger $ledger, PostingContext $context, string $concept, int|float $total): int
    {
        return $ledger->insert(
            "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
             VALUES (?, ?, ?, ?, 0, ?, ?, 0, '1')",
            [$context->number, PostingContext::VOUCHER_TYPE, $context->date, $concept, CashReceiptLedger::text($total), CashReceiptLedger::text($total)],
        );
    }

    /**
     * Marks every year of a property tax settlement as paid in the property's
     * assessments.
     */
    private function markYearsPaid(CashReceiptLedger $ledger, string $settlement): void
    {
        foreach ($ledger->select('SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial = ?', [$settlement]) as $year) {
            $ledger->update(
                "UPDATE tesoprediosavaluos SET pago = 'S' WHERE codigocatastral = (SELECT codigocatastral FROM tesoliquidapredial WHERE idpredial = ?) AND vigencia = ?",
                [$settlement, (string) $year['vigliquidada']],
            );
        }
    }
}
