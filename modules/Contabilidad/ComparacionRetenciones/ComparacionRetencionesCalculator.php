<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRetenciones;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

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
 * The legacy quirks are kept (see docs/es/contabilidad/comparar-retenciones-contabilidad.md);
 * each has its own test.
 */
final class ComparacionRetencionesCalculator
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return list<ComparacionRetencionesEntry>
     */
    public function calculate(ComparacionRetencionesMode $mode, ComparacionRetencionesCriteria $criteria): array
    {
        $voucherType = $this->db->table('tipo_comprobante')
            ->select('id_cat', 'codigo')
            ->whereRaw('codigo = ? + 0', [$mode->voucherType()])
            ->get()
            ->first();
        $voucherCategory = (string) ($voucherType->id_cat ?? '');
        $voucherCode = (string) ($voucherType->codigo ?? '');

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
        $orders = $this->db->table('tesoordenpago')
            ->select('id_orden', 'estado', 'conceptorden', 'fecha', 'vigencia', 'valorretenciones')
            ->where('tipo_mov', '201')
            ->when($criteria->isFiltered(), fn (Builder $query): Builder => $query->where('fecha', '>=', $criteria->dateFrom)->where('fecha', '<=', $criteria->dateTo))
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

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
        $orders = $this->db->query()
            ->fromRaw('tesoordenpago AS TEO, tesoegresos AS TE')
            ->select('TE.id_egreso', 'TEO.id_orden', 'TEO.estado', 'TE.concepto', 'TE.fecha', 'TEO.vigencia', 'TEO.valorretenciones', 'TE.valortotal', 'TEO.medio_pago')
            ->where('TEO.tipo_mov', '201')
            ->whereColumn('TEO.id_orden', 'TE.id_orden')
            ->when($criteria->isFiltered(), fn (Builder $query): Builder => $query->where('TE.fecha', '>=', $criteria->dateFrom)->where('TE.fecha', '<=', $criteria->dateTo))
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

        $entries = [];
        foreach ($orders as $order) {
            $disbursementId = (string) $order['id_egreso'];
            $orderId = (string) $order['id_orden'];
            $paid = $this->paidBy($disbursementId);
            $treasuryTotal = $paid['gross'] ?? $this->orderTotal($orderId);
            $voucherTotal = $this->voucherDebit($mode, $orderId, 'cuenta_cred', $disbursementId);

            $bankCredit = $this->db->table('comprobante_det')
                ->selectRaw('SUM(valcredito) AS credit')
                ->where('tipo_comp', '6')
                ->where('numerotipo', $disbursementId)
                ->whereRaw("SUBSTRING(cuenta, 1, 4) = '1110'")
                ->get()
                ->first()
                ?->credit;
            $voucherWithholdings = round((float) $order['valortotal'] - (float) $bankCredit, 2);
            $treasuryWithholdings = $paid['withheld'] ?? (float) $order['valorretenciones'];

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
     * Lo que pagó y retuvo un egreso, o null si es anterior a los pagos
     * parciales y pagó la orden completa.
     *
     * @return array{gross: float, withheld: float}|null
     */
    private function paidBy(string $disbursementId): ?array
    {
        $paid = $this->db->table('tesoegresos_det')->where('id_egreso', $disbursementId)->selectRaw('SUM(valor_bruto) AS gross, SUM(valor_retencion) AS withheld')->first();

        return $paid?->gross === null ? null : ['gross' => (float) $paid->gross, 'withheld' => (float) $paid->withheld];
    }

    /**
     * The sum of the order's lines of value above zero; zero when it has none.
     */
    private function orderTotal(string $orderId): float
    {
        $total = $this->db->table('tesoordenpago_det')
            ->selectRaw('SUM(valor) AS total')
            ->where('id_orden', $orderId)
            ->where('tipo_mov', '201')
            ->where('valor', '>', '0')
            ->get()
            ->first()
            ?->total;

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
        $accounts = $this->db->table('tesoordenpago_cuenta')
            ->distinct()
            ->select("{$accountColumn} as account")
            ->where('id_orden', $orderId)
            ->get();

        $total = 0.0;
        foreach ($accounts as $account) {
            $debit = $this->db->table('comprobante_det')
                ->selectRaw('SUM(valdebito) AS debit')
                ->where('tipo_comp', $mode->voucherType())
                ->where('numerotipo', $documentNumber)
                ->whereRaw('cuenta = ?', [$account->account])
                ->get()
                ->first()
                ?->debit;
            $total += (float) $debit;
        }

        return $total;
    }
}
