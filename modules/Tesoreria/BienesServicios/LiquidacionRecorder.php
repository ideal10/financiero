<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\PeriodoCerrado;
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
 * Saves a goods and services settlement as the Guardar button of
 * teso-liquidabienesservicios.php did: its voucher (type 41) with the
 * causation, VAT and withholding lines, the settlement, its incomes and its
 * withholdings.
 *
 * It writes the same rows as the legacy screen, including what the legacy
 * screen got wrong (see docs/es/tesoreria/liquidacion-bienes-servicios.md): the voucher
 * takes every parametrization of the accounting concept dated before the
 * settlement, books the VAT of every line by the last income looked up,
 * books each withholding once per line and credits the VAT and the
 * withholdings to the debit account of the causation.
 *
 * Unlike the legacy screen, everything is saved in one transaction and the
 * voucher goes through ComprobanteStore: its header totals are the sums of its
 * lines, a settlement whose lines do not balance (e.g. a concept with two
 * debit parametrizations) is refused, and a settlement without voucher lines
 * (no causation, no accounting concept) saves no empty voucher.
 */
final class LiquidacionRecorder
{
    public const int VOUCHER_TYPE = 41;

    public function __construct(
        private readonly mysqli $connection,
        private readonly PeriodoCerrado $closedPeriod,
        private readonly LiquidacionCatalog $catalog,
    ) {
    }

    /**
     * @return int the settlement's number
     *
     * @throws InvalidLiquidacion when the date is in a period closed to the user
     * @throws InvalidComprobanteWrite when the voucher store refuses the voucher
     */
    public function record(Liquidacion $settlement, string $user, ?AuditContext $audit = null): int
    {
        if (! $this->closedPeriod->isOpenFor($user, $settlement->date)) {
            throw new InvalidLiquidacion('No Tiene los Permisos para Modificar este Documento');
        }

        $this->connection->begin_transaction();
        try {
            $number = $this->save($settlement, $user, $audit);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $number;
    }

    private function save(Liquidacion $settlement, string $user, ?AuditContext $audit): int
    {
        $number = $this->catalog->nextNumber();
        $concept = $settlement->savedConcept();
        $total = $settlement->netTotal();

        $voucherLines = [];
        if ($settlement->hasCausation()) {
            foreach ($settlement->lines as $line) {
                array_push($voucherLines, ...$this->bookLine($settlement, $line));
            }
        }
        if ($voucherLines !== []) {
            (new ComprobanteStore($this->connection))->create(
                self::VOUCHER_TYPE,
                $number,
                $settlement->date,
                $concept,
                $voucherLines,
                CabeceraTotals::DebitCredit,
                WriteGuard::forUser($this->closedPeriod, $user),
            );
        }

        Query::execute(
            $this->connection,
            "INSERT INTO tesobienesservicios (id_recaudo, id_comp, fecha, vigencia, tercero, valortotal, concepto, estado, cc, tipo_causacion)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'S', ?, ?)",
            [$number, $number, $settlement->date, $settlement->fiscalYear, $settlement->thirdParty, $total, $concept, $settlement->costCenter, $settlement->causation],
        );
        foreach ($settlement->lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente, iva, cod_iva) VALUES (?, ?, ?, 'S', ?, ?, ?, ?)",
                [$number, $line->incomeCode, $line->netValue, $line->costCenter, $line->source, $line->vatValue, $line->vatCode],
            );
        }
        foreach ($settlement->withholdings as $withholding) {
            // The legacy insert failed silently on a withholding listed twice (same key).
            Query::execute(
                $this->connection,
                "INSERT IGNORE INTO tesobienesservicios_retenciones (id_retencion, id_orden, porcentaje, valor, estado, causacion, pasa_ppto)
                 VALUES (?, ?, ?, ?, 'S', '', '')",
                [$withholding->id, $number, $withholding->percentage, $withholding->value],
            );
        }
        if ($audit !== null) {
            (new AuditLog($this->connection))->record(LiquidacionAudit::created($audit, $number, $settlement));
        }

        return $number;
    }

    /**
     * @return list<ComprobanteLine>
     */
    private function bookLine(Liquidacion $settlement, LiquidacionLine $line): array
    {
        $name = strtoupper($line->incomeName);
        $lines = [];

        // The account the VAT and the withholdings are credited to: the last debit account of the causation.
        $debitAccount = '';
        $causation = Query::select(
            $this->connection,
            "SELECT cuenta, cc, debito FROM conceptoscontables_det
              WHERE modulo = '4' AND tipo = 'C' AND fechainicial < ? AND cc = ? AND codigo = ? AND cuenta != ''
              ORDER BY fechainicial ASC",
            [$settlement->date, $line->costCenter, $line->accountingConcept],
        );
        foreach ($causation as $row) {
            $isDebit = $row['debito'] === 'S';
            if ($isDebit) {
                $debitAccount = (string) $row['cuenta'];
            }
            $lines[] = $this->voucherLine($settlement, (string) $row['cuenta'], (string) $row['cc'], 'Causacion '.$name, $isDebit ? $line->netValue : 0.0, $isDebit ? 0.0 : $line->netValue);
        }

        if ($settlement->isTaxed) {
            $rate = (float) ($this->catalog->vatConcept($line->vatCode)['percentage'] ?? 0);
            $vat = round($line->netValue * ($rate / 100), 2);
            if ($vat > 0) {
                $vatAccount = Query::select(
                    $this->connection,
                    "SELECT cuenta, cc FROM conceptoscontables_det
                      WHERE credito = 'S' AND modulo = '4' AND tipo = 'IG' AND fechainicial < ? AND cc = ? AND codigo = ? AND cuenta != ''
                      ORDER BY fechainicial ASC LIMIT 1",
                    [$settlement->date, $line->costCenter, $line->vatCode],
                )[0] ?? [];
                $detail = 'IVA '.$line->vatCode.' '.$name;
                $lines[] = $this->voucherLine($settlement, (string) ($vatAccount['cuenta'] ?? ''), (string) ($vatAccount['cc'] ?? ''), $detail, 0.0, $vat);
                $lines[] = $this->voucherLine($settlement, $debitAccount, (string) ($vatAccount['cc'] ?? ''), $detail, $vat, 0.0);
            }
        }

        foreach ($settlement->withholdings as $withholding) {
            $code = $withholding->code();
            $incomeConcept = Query::select(
                $this->connection,
                "SELECT conceptoingreso FROM tesoretenciones_det WHERE codigo = ? AND tipoconce = 'RE-RI' LIMIT 1",
                [$code],
            )[0]['conceptoingreso'] ?? '';
            $account = Query::select(
                $this->connection,
                "SELECT cuenta, cc FROM conceptoscontables_det
                  WHERE debito = 'S' AND modulo = '4' AND tipo = 'RI' AND fechainicial < ? AND cc = ? AND codigo = ? AND cuenta != '' LIMIT 1",
                [$settlement->date, $line->costCenter, (string) $incomeConcept],
            )[0] ?? [];
            $detail = 'Retención '.$code.' '.$name;
            $lines[] = $this->voucherLine($settlement, (string) ($account['cuenta'] ?? ''), (string) ($account['cc'] ?? ''), $detail, $withholding->value, 0.0);
            $lines[] = $this->voucherLine($settlement, $debitAccount, (string) ($account['cc'] ?? ''), $detail, 0.0, $withholding->value);
        }

        return $lines;
    }

    private function voucherLine(Liquidacion $settlement, string $account, string $costCenter, string $detail, float $debit, float $credit): ComprobanteLine
    {
        return ComprobanteLine::of($account, $settlement->thirdParty, $costCenter, $detail, $debit, $credit);
    }
}
