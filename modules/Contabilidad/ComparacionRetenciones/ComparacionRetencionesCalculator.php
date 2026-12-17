<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRetenciones;

use App\Query;
use mysqli;

/**
 * Builds the Comparar valor CxP contabilidad - CxP tesorería (retenciones) and
 * Comparar valor egreso contabilidad - egreso tesorería (retenciones) reports
 * with the queries of the legacy screens (`cont-comparacxp.php` and
 * `cont-comparaegresocxp.php`): each payment order (movement 201) with the
 * total of its lines, the sums its voucher posts on the accounts of its
 * payment accounting, and its withholdings. One row per order, in the order the
 * database returns them (the legacy queries had no ORDER BY); per order,
 * queries for its lines, its accounts and each account's sum.
 *
 * - Obligations (voucher type 11): the treasury total is the sum of the
 *   order's positive lines; the accounting total, the vouchers' debit on each
 *   distinct debit account of the order's accounting; the accounting
 *   withholdings, the vouchers' debit (not the credit) on each distinct
 *   credit account.
 * - Disbursements (voucher type 6), one row per order with its disbursement:
 *   the same treasury total; the accounting total, the debit of the
 *   disbursement's voucher on each distinct credit account; the accounting
 *   withholdings, the disbursement's total minus the voucher's credit on the
 *   accounts starting with 1110, rounded to cents.
 *
 * The legacy quirks are kept (see docs/es/comparar-retenciones-contabilidad.md);
 * each has its own test.
 */
final class ComparacionRetencionesCalculator
{
    public function __construct(private readonly mysqli $entity)
    {
    }

    /**
     * @return list<ComparacionRetencionesEntry>
     */
    public function calculate(ComparacionRetencionesMode $mode, ComparacionRetencionesCriteria $criteria): array
    {
        $voucherType = Query::select($this->entity, "SELECT id_cat, codigo FROM tipo_comprobante WHERE codigo = {$mode->voucherType()}")[0] ?? null;
        $voucherCategory = (string) ($voucherType['id_cat'] ?? '');
        $voucherCode = (string) ($voucherType['codigo'] ?? '');

        return match ($mode) {
            ComparacionRetencionesMode::Payable => $this->payables($criteria, $voucherCategory, $voucherCode),
            ComparacionRetencionesMode::Disbursement => $this->disbursements($criteria, $voucherCategory, $voucherCode),
        };
    }

    /**
     * @return list<ComparacionRetencionesEntry>
     */
    private function payables(ComparacionRetencionesCriteria $criteria, string $voucherCategory, string $voucherCode): array
    {
        $mode = ComparacionRetencionesMode::Payable;
        $orders = Query::select(
            $this->entity,
            "SELECT id_orden, estado, conceptorden, fecha, vigencia, valorretenciones FROM tesoordenpago WHERE tipo_mov = '201'".($criteria->isFiltered() ? ' AND fecha >= ? AND fecha <= ?' : ''),
            $criteria->isFiltered() ? [$criteria->dateFrom, $criteria->dateTo] : [],
        );

        $entries = [];
        foreach ($orders as $order) {
            $orderId = (string) $order['id_orden'];
            $treasuryTotal = $this->orderTotal($orderId);
            $voucherTotal = $this->voucherDebit($mode, $orderId, 'cuenta_deb', $orderId);
            $voucherWithholdings = $this->voucherDebit($mode, $orderId, 'cuenta_cred', $orderId);
            $treasuryWithholdings = (float) $order['valorretenciones'];

            $entries[] = new ComparacionRetencionesEntry(
                $orderId,
                (string) $order['fecha'],
                (string) $order['conceptorden'],
                null,
                $treasuryTotal,
                $voucherTotal,
                $treasuryWithholdings,
                $voucherWithholdings,
                ComparacionRetencionesStatus::resolve($mode, (string) $order['estado'], $treasuryTotal, $voucherTotal, $treasuryWithholdings, $voucherWithholdings, 1),
                $voucherCategory,
                $voucherCode,
            );
        }

        return $entries;
    }

    /**
     * @return list<ComparacionRetencionesEntry>
     */
    private function disbursements(ComparacionRetencionesCriteria $criteria, string $voucherCategory, string $voucherCode): array
    {
        $mode = ComparacionRetencionesMode::Disbursement;
        $orders = Query::select(
            $this->entity,
            "SELECT TE.id_egreso, TEO.id_orden, TEO.estado, TE.concepto, TE.fecha, TEO.vigencia, TEO.valorretenciones, TE.valortotal, TEO.medio_pago FROM tesoordenpago AS TEO, tesoegresos AS TE WHERE TEO.tipo_mov = '201' AND TEO.id_orden = TE.id_orden".($criteria->isFiltered() ? ' AND TE.fecha >= ? AND TE.fecha <= ?' : ''),
            $criteria->isFiltered() ? [$criteria->dateFrom, $criteria->dateTo] : [],
        );

        $entries = [];
        foreach ($orders as $order) {
            $disbursementId = (string) $order['id_egreso'];
            $orderId = (string) $order['id_orden'];
            $treasuryTotal = $this->orderTotal($orderId);
            $voucherTotal = $this->voucherDebit($mode, $orderId, 'cuenta_cred', $disbursementId);

            $bankCredit = Query::select(
                $this->entity,
                "SELECT SUM(valcredito) AS credit FROM comprobante_det WHERE tipo_comp = '6' AND numerotipo = ? AND SUBSTRING(cuenta, 1, 4) = '1110'",
                [$disbursementId],
            )[0]['credit'] ?? null;
            $voucherWithholdings = round((float) $order['valortotal'] - (float) $bankCredit, 2);
            $treasuryWithholdings = (float) $order['valorretenciones'];

            /*
             * The legacy page compared the order's id, not its status, with R,
             * so no row is ever reversed: it is kept as it was.
             */
            $entries[] = new ComparacionRetencionesEntry(
                $disbursementId,
                (string) $order['fecha'],
                (string) $order['concepto'],
                $order['medio_pago'] == 1 ? 'CSF' : 'SSF',
                $treasuryTotal,
                $voucherTotal,
                $treasuryWithholdings,
                $voucherWithholdings,
                ComparacionRetencionesStatus::resolve($mode, $orderId, $treasuryTotal, $voucherTotal, $treasuryWithholdings, $voucherWithholdings, $order['medio_pago']),
                $voucherCategory,
                $voucherCode,
            );
        }

        return $entries;
    }

    /**
     * The sum of the order's lines of value above zero; zero when it has none.
     */
    private function orderTotal(string $orderId): float
    {
        $total = Query::select(
            $this->entity,
            "SELECT SUM(valor) AS total FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201' AND valor > '0'",
            [$orderId],
        )[0]['total'] ?? null;

        return (float) $total;
    }

    /**
     * The voucher's debit added up for each distinct account of the order's
     * accounting (`tesoordenpago_cuenta`), in the order the database returns
     * them: the debit, whichever side's accounts are read.
     *
     * @param  'cuenta_deb'|'cuenta_cred'  $accountColumn
     * @param  string  $documentNumber  the voucher's number: the order's, or the disbursement's
     */
    private function voucherDebit(ComparacionRetencionesMode $mode, string $orderId, string $accountColumn, string $documentNumber): float
    {
        $accounts = Query::select($this->entity, "SELECT DISTINCT {$accountColumn} AS account FROM tesoordenpago_cuenta WHERE id_orden = ?", [$orderId]);

        $total = 0.0;
        foreach ($accounts as $account) {
            $debit = Query::select(
                $this->entity,
                'SELECT SUM(valdebito) AS debit FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? AND cuenta = ?',
                [$mode->voucherType(), $documentNumber, $account['account']],
            )[0]['debit'] ?? null;
            $total += (float) $debit;
        }

        return $total;
    }
}
