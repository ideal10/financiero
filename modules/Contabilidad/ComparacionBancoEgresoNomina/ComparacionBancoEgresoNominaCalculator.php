<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionBancoEgresoNomina;

use Illuminate\Database\Connection;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\TipoComprobanteCatalog;

/**
 * Builds the Comparar valor banco - egreso nómina neto report with the
 * queries of the legacy screen (`cont-comparabancoegresonomina.php`): each
 * payroll disbursement (`tesoegresosnomina`) of the period with the sum of
 * its detail lines, next to the credits to bank accounts (accounts starting
 * with 11) of its type 17 voucher.
 *
 * Per disbursement, as the legacy page did:
 *
 * - only disbursements with at least one detail line are listed (the detail
 *   is joined), of any movement type, from the last id to the first (the
 *   legacy page listed them from the first);
 * - the treasury amount is the sum of the detail values, of any status;
 * - the accounting amount is the sum of the voucher's bank credits. The query
 *   has no GROUP BY, so it always returns one row: with no line the sum is
 *   blank (zero) and the voucher status is blank, and the status read is
 *   that of whichever voucher header the database joins first;
 * - the difference is both amounts rounded to whole pesos, subtracted;
 * - the row colour is decided in the legacy order, the last rule winning:
 *   Diferencias (not for a reversed one), Estado distinto, SSF (see
 *   ComparacionBancoEgresoNominaStatus). The legacy red background (a
 *   reversed disbursement with an active voucher) was always covered by
 *   Estado distinto, so it never showed and is not a status;
 * - a reversed disbursement is written in red unless its voucher is active.
 *
 * The legacy quirks are kept (see docs/es/contabilidad/comparar-banco-egreso-nomina.md);
 * each has its own test.
 */
final class ComparacionBancoEgresoNominaCalculator
{
    /** The voucher type of the payroll disbursements. */
    private const string PAYROLL_DISBURSEMENT_VOUCHER_TYPE = '17';

    private const string REVERSED = 'R';

    private const string WITHOUT_FUNDS = 'SSF';

    private readonly TipoComprobanteCatalog $catalog;

    public function __construct(private readonly Connection $db)
    {
        $this->catalog = new TipoComprobanteCatalog($db);
    }

    /**
     * @return list<ComparacionBancoEgresoNominaEntry>
     */
    public function calculate(ComparacionBancoEgresoCriteria $criteria): array
    {
        /*
         * The legacy query grouped by TD.id_egreso; the join makes it the
         * same group as T.id_egreso (the key), which also runs under
         * ONLY_FULL_GROUP_BY.
         */
        $disbursements = $this->db->table('tesoegresosnomina as T')
            ->select('T.id_egreso')
            ->selectRaw('SUM(TD.valor) AS amount')
            ->addSelect('T.estado', 'T.concepto', 'T.fecha', 'T.medio_pago')
            ->join('tesoegresosnomina_det as TD', 'TD.id_egreso', '=', 'T.id_egreso')
            ->where('T.fecha', '>=', $criteria->dateFrom)
            ->where('T.fecha', '<=', $criteria->dateTo)
            ->groupBy('T.id_egreso')
            ->orderByDesc('T.id_egreso')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

        return array_map(fn (array $row): ComparacionBancoEgresoNominaEntry => $this->entry($row), $disbursements);
    }

    /**
     * @param  array<string, mixed>  $disbursement
     */
    private function entry(array $disbursement): ComparacionBancoEgresoNominaEntry
    {
        $disbursementId = (string) $disbursement['id_egreso'];
        $disbursementStatus = (string) $disbursement['estado'];
        $paymentMethod = (string) $disbursement['medio_pago'];

        $voucher = (array) $this->db->query()
            ->fromRaw('comprobante_det C, comprobante_cab CB')
            ->select('C.numerotipo')
            ->selectRaw('SUM(C.valcredito) AS credit')
            ->addSelect('C.cuenta', 'C.tipo_comp', 'CB.estado')
            ->where('C.numerotipo', $disbursementId)
            ->where('C.tipo_comp', self::PAYROLL_DISBURSEMENT_VOUCHER_TYPE)
            ->whereColumn('C.numerotipo', 'CB.numerotipo')
            ->whereColumn('C.tipo_comp', 'CB.tipo_comp')
            ->whereRaw("LEFT(cuenta, 2) = '11'")
            ->get()
            ->first();

        $treasuryAmount = round((float) $disbursement['amount']);
        $accountingAmount = round((float) ($voucher['credit'] ?? 0));
        $difference = $treasuryAmount - $accountingAmount;
        $isVoucherActive = (string) ($voucher['estado'] ?? '') === '1';
        $isReversed = $disbursementStatus === self::REVERSED;

        $status = ComparacionBancoEgresoNominaStatus::Matching;
        if ($difference != 0 && ! $isReversed) {
            $status = ComparacionBancoEgresoNominaStatus::Difference;
        }
        if ($disbursementStatus !== ($isVoucherActive ? 'S' : 'N')) {
            $status = ComparacionBancoEgresoNominaStatus::StatusMismatch;
        }
        if ($paymentMethod === self::WITHOUT_FUNDS) {
            $status = ComparacionBancoEgresoNominaStatus::WithoutFunds;
        }

        /*
         * The legacy row looked the type up by the line's tipo_comp; with no
         * line it was blank, the lookup failed and the double click did
         * nothing.
         */
        $voucherType = ($voucher['tipo_comp'] ?? null) === null
            ? ['code' => '', 'category' => '']
            : $this->catalog->byNumericCode((string) $voucher['tipo_comp']);

        return new ComparacionBancoEgresoNominaEntry(
            disbursementId: $disbursementId,
            date: (string) $disbursement['fecha'],
            paymentMethod: $paymentMethod,
            concept: (string) $disbursement['concepto'],
            treasuryAmount: $treasuryAmount,
            accountingAmount: $accountingAmount,
            difference: $difference,
            status: $status,
            isReversedText: $isReversed && ! $isVoucherActive,
            voucherCategory: $voucherType['category'],
            voucherTypeCode: $voucherType['code'],
            voucherNumber: $voucherType['category'] === '' ? '' : (string) $voucher['numerotipo'],
        );
    }
}
