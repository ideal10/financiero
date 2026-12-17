<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Saves a goods and services receipt as the Guardar button of
 * teso-ingresoBienesServicios.php did: the receipt
 * (`teso_ingreso_bienes_servicios`, movement 201), its lines (D incomes, I
 * VAT, RL the settlement's withholdings, RN the added ones) and its voucher
 * (type 42).
 *
 * It writes the same rows as the legacy screen, including what the legacy
 * screen got wrong, so a fix is a deliberate change: the voucher header has
 * zero totals; every
 * causation line takes off all the added withholdings and all the
 * settlement's non-VAT withholdings; the causation credit goes to the oldest
 * parametrization's debit account, which the VAT and the added withholdings
 * are then credited to (the last line's); the VAT is paired with the lines
 * by its own position, skipping lines without VAT, and takes off all the
 * settlement's VAT withholdings each time; and the debit of an added
 * withholding is described with the income in the withholding's position.
 *
 * With an audit context, it also logs the receipt in `auditoria`
 * (ReceiptAudit); the legacy screen did not.
 *
 * Unlike the legacy screen, the user's period must be open, everything is
 * saved in one transaction, and the voucher goes through ComprobanteStore: lines
 * that do not balance are refused, and a receipt without voucher lines
 * saves no empty voucher.
 */
final class ReceiptRecorder
{
    public const int VOUCHER_TYPE = 42;

    public const string MOVEMENT = '201';

    public function __construct(
        private readonly mysqli $connection,
        private readonly ReceiptCatalog $catalog,
    ) {
    }

    /**
     * @return int the receipt's number
     *
     * @throws InvalidComprobanteWrite when the period is closed to the user or the voucher store refuses the voucher
     */
    public function record(Receipt $receipt, WriteGuard $guard, ?AuditContext $audit = null): int
    {
        $guard->assertOpen([$receipt->date]);

        $this->connection->begin_transaction();
        try {
            $number = $this->save($receipt, $guard, $audit);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $number;
    }

    private function save(Receipt $receipt, WriteGuard $guard, ?AuditContext $audit): int
    {
        $number = $this->catalog->nextNumber();
        $year = $receipt->fiscalYear();
        if ($receipt->mode === Receipt::BANK) {
            $bankAccount = $this->catalog->bankAccount($receipt->bankAccountNumber);
            $cashAccount = '';
        } else {
            $bankAccount = '';
            $cashAccount = $this->catalog->cashAccount();
        }
        $debitAccount = $bankAccount !== '' ? $bankAccount : $cashAccount;
        $vat = $this->catalog->vat($receipt->lines);
        $withheld = $receipt->withheldTotal();

        Query::execute(
            $this->connection,
            "INSERT INTO teso_ingreso_bienes_servicios (id_recibos, fecha, vigencia, id_recaudo, cuentacaja, cuentabanco, concepto, tercero, valor, retencion, iva, neto_pagar, estado, tipo_mov)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?)",
            [$number, $receipt->date, $year, $receipt->settlement, $cashAccount, $bankAccount, $receipt->concept, $receipt->thirdParty, $receipt->value, $withheld, $vat['total'], $receipt->netValue($vat['total']), self::MOVEMENT],
        );
        $voucherLines = [];

        // The causation's debit account of the last line: the VAT and the added withholdings are credited to it.
        $causationAccount = '';
        foreach ($receipt->lines as $line) {
            $this->receiptLine($number, $line->incomeCode, $line->incomeName, 'D', '0', $line->total, $line->costCenter, $line->source);

            $value = $line->value - abs($receipt->addedWithheld()) - $receipt->generalWithheld;
            $detail = 'Causación '.strtoupper($line->incomeName);
            $voucherLines[] = $this->voucherLine($receipt, $debitAccount, $line->costCenter, $detail, $value, 0.0);

            $concept = (string) (Query::select($this->connection, 'SELECT concepto FROM tesoingresos_ventas_det WHERE codigo = ? LIMIT 1', [$line->incomeCode])[0]['concepto'] ?? '');
            $causationAccount = $this->oldestDebitAccount('C', $receipt->date, $line->costCenter, $concept);
            $voucherLines[] = $this->voucherLine($receipt, $causationAccount, $line->costCenter, $detail, 0.0, $value);
        }

        $firstLine = $receipt->lines[0] ?? null;
        $costCenter = $firstLine->costCenter ?? '';
        $source = $firstLine->source ?? '';
        $savedVat = [];
        foreach ($vat['rows'] as $index => $row) {
            $line = $receipt->lines[$index] ?? null;
            $lineVat = $line->vat ?? 0.0;
            $this->receiptLine($number, $row['code'], $row['name'], 'I', $row['percentage'], $lineVat, $costCenter, $source);
            $savedVat[] = ['code' => $row['code'], 'name' => $row['name'], 'percentage' => $row['percentage'], 'value' => $lineVat];

            $value = $lineVat - $receipt->vatWithheld;
            $voucherLines[] = $this->voucherLine($receipt, $debitAccount, $costCenter, 'Iva '.strtoupper($row['name']), $value, 0.0);
            $voucherLines[] = $this->voucherLine($receipt, $causationAccount, $costCenter, 'IG '.strtoupper($line->incomeName ?? ''), 0.0, $value);
        }

        foreach ($receipt->withholdings as $index => $withholding) {
            if ($withholding->isFromSettlement()) {
                $this->receiptLine($number, $withholding->code, $withholding->name, 'RL', $withholding->percentage, $withholding->value, $costCenter, $source);

                continue;
            }

            $this->receiptLine($number, $withholding->code, $withholding->name, 'RN', $withholding->percentage, $withholding->value, $costCenter, $source);
            $incomeConcept = (string) (Query::select(
                $this->connection,
                "SELECT conceptoingreso FROM tesoretenciones_det WHERE codigo = ? AND tipoconce = 'RE-RI' LIMIT 1",
                [$withholding->code],
            )[0]['conceptoingreso'] ?? '');
            $withholdingAccount = $this->oldestDebitAccount('RI', $receipt->date, $costCenter, $incomeConcept);
            $voucherLines[] = $this->voucherLine($receipt, $causationAccount, $costCenter, 'Retención '.strtoupper($withholding->name), 0.0, $withholding->value);
            $voucherLines[] = $this->voucherLine($receipt, $withholdingAccount, $costCenter, 'Retención '.strtoupper($receipt->lines[$index]->incomeName ?? ''), $withholding->value, 0.0);
        }

        if ($voucherLines !== []) {
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $receipt->date, strtoupper($receipt->concept), $voucherLines, CabeceraTotals::Zero, $guard);
        }

        if ($audit !== null) {
            (new AuditLog($this->connection))->record(ReceiptAudit::created($audit, $number, $receipt, $debitAccount, $savedVat, $vat['total']));
        }

        return $number;
    }

    /**
     * The debit account of the oldest parametrization of the concept dated
     * before the receipt, as the legacy screen picked it (ORDER BY
     * fechainicial ASC, first row).
     */
    private function oldestDebitAccount(string $type, string $date, string $costCenter, string $concept): string
    {
        return (string) (Query::select(
            $this->connection,
            "SELECT cuenta FROM conceptoscontables_det
              WHERE modulo = '4' AND tipo = ? AND fechainicial < ? AND cc = ? AND codigo = ? AND cuenta != '' AND debito = 'S'
              ORDER BY fechainicial ASC LIMIT 1",
            [$type, $date, $costCenter, $concept],
        )[0]['cuenta'] ?? '');
    }

    private function receiptLine(int $number, string $code, string $name, string $type, string $percentage, float $value, string $costCenter, string $source): void
    {
        Query::execute(
            $this->connection,
            "INSERT INTO teso_ingreso_bienes_servicios_det (id_det, id_recibos, codigo, nombre, tipo, porcentaje, valor, cc, fuente, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'S')",
            [$this->catalog->nextLineId(), $number, $code, $name, $type, $percentage, $value, $costCenter, $source],
        );
    }

    private function voucherLine(Receipt $receipt, string $account, string $costCenter, string $detail, float $debit, float $credit): ComprobanteLine
    {
        return ComprobanteLine::of($account, $receipt->thirdParty, $costCenter, $detail, $debit, $credit);
    }
}
