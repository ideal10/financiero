<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionBancoEgreso;

use Modules\Contabilidad\TipoComprobanteCatalog;
use App\Query;
use mysqli;

/**
 * Builds the Comparar valor banco - egreso neto report with the queries of
 * the legacy screen (`cont-comparabancoegreso.php`): each treasury
 * disbursement (`tesoegresos`, `tipo_mov = '201'`) of the period, next to the
 * credits to bank accounts (accounts starting with 11) of its type 6 voucher.
 *
 * Per disbursement, as the legacy page did:
 *
 * - the payment method is that of the first `tesoordenpago` row of its
 *   payment order, of any movement type: SSF when it is 2, CSF otherwise
 *   (also when the order has no row);
 * - the accounting amount is the sum of the voucher's bank credits. The query
 *   has no GROUP BY, so it always returns one row: with no line the sum is
 *   blank (zero) and the voucher status is blank, and the status read is
 *   that of whichever voucher header the database joins first;
 * - the difference is both amounts rounded to two decimals, subtracted;
 * - the row colour is decided in the legacy order, the last rule winning:
 *   Diferencias, Reversado, Anulado, SSF (see ComparacionBancoEgresoStatus).
 *
 * The rows come in the order the database reads the disbursements, as the
 * legacy query had no ORDER BY. The legacy quirks are kept (see
 * docs/es/comparar-banco-egreso.md); each has its own test.
 */
final class ComparacionBancoEgresoCalculator
{
    /** The voucher type of the treasury disbursements. */
    private const string DISBURSEMENT_VOUCHER_TYPE = '6';

    /** The payment method of the payment orders without fund transfer. */
    private const int WITHOUT_FUNDS = 2;

    private readonly TipoComprobanteCatalog $catalog;

    public function __construct(private readonly mysqli $entity)
    {
        $this->catalog = new TipoComprobanteCatalog($entity);
    }

    /**
     * @return list<ComparacionBancoEgresoEntry>
     */
    public function calculate(ComparacionBancoEgresoCriteria $criteria): array
    {
        $disbursements = Query::select(
            $this->entity,
            "SELECT T.id_egreso, T.valorpago, T.estado, T.concepto, T.fecha, T.id_orden
               FROM tesoegresos T
              WHERE T.tipo_mov = '201' AND T.fecha >= ? AND T.fecha <= ?",
            [$criteria->dateFrom, $criteria->dateTo],
        );

        return array_map(fn (array $row): ComparacionBancoEgresoEntry => $this->entry($row), $disbursements);
    }

    /**
     * @param  array<string, mixed>  $disbursement
     */
    private function entry(array $disbursement): ComparacionBancoEgresoEntry
    {
        $disbursementId = (string) $disbursement['id_egreso'];
        $disbursementStatus = (string) $disbursement['estado'];
        $paymentMethod = $this->isWithoutFunds((string) $disbursement['id_orden']) ? 'SSF' : 'CSF';

        $voucher = Query::select(
            $this->entity,
            "SELECT C.numerotipo, SUM(C.valcredito) AS credit, C.cuenta, C.tipo_comp, CB.estado
               FROM comprobante_det C, comprobante_cab CB
              WHERE C.numerotipo = ? AND C.tipo_comp = ? AND C.numerotipo = CB.numerotipo AND C.tipo_comp = CB.tipo_comp
                AND LEFT(cuenta, 2) = '11'",
            [$disbursementId, self::DISBURSEMENT_VOUCHER_TYPE],
        )[0] ?? [];

        $treasuryAmount = round((float) $disbursement['valorpago'], 2);
        $accountingAmount = round((float) ($voucher['credit'] ?? 0), 2);
        $difference = $treasuryAmount - $accountingAmount;
        $isVoucherActive = (string) ($voucher['estado'] ?? '') === '1';

        $status = ComparacionBancoEgresoStatus::Matching;
        if ($difference != 0) {
            $status = ComparacionBancoEgresoStatus::Difference;
        }
        if ($isVoucherActive && $disbursementStatus === 'R') {
            $status = ComparacionBancoEgresoStatus::Reversed;
        }
        if (! $isVoucherActive || $disbursementStatus === 'N') {
            $status = ComparacionBancoEgresoStatus::Annulled;
        }
        if ($paymentMethod === 'SSF') {
            $status = ComparacionBancoEgresoStatus::WithoutFunds;
        }

        /*
         * The legacy row looked the type up by the line's tipo_comp; with no
         * line it was blank, the lookup failed and the double click did
         * nothing.
         */
        $voucherType = ($voucher['tipo_comp'] ?? null) === null
            ? ['code' => '', 'category' => '']
            : $this->catalog->byNumericCode((string) $voucher['tipo_comp']);

        return new ComparacionBancoEgresoEntry(
            disbursementId: $disbursementId,
            date: (string) $disbursement['fecha'],
            paymentMethod: $paymentMethod,
            concept: (string) $disbursement['concepto'],
            treasuryAmount: $treasuryAmount,
            accountingAmount: $accountingAmount,
            difference: $difference,
            status: $status,
            voucherCategory: $voucherType['category'],
            voucherTypeCode: $voucherType['code'],
            voucherNumber: $voucherType['category'] === '' ? '' : (string) $voucher['numerotipo'],
        );
    }

    /**
     * Whether the first row of the payment order, of any movement type, has
     * payment method 2, as the legacy `medio_pago == 2` read it.
     */
    private function isWithoutFunds(string $paymentOrderId): bool
    {
        $paymentMethod = Query::select(
            $this->entity,
            'SELECT medio_pago FROM tesoordenpago WHERE id_orden = ?',
            [$paymentOrderId],
        )[0]['medio_pago'] ?? null;

        return is_numeric($paymentMethod) && (float) $paymentMethod == self::WITHOUT_FUNDS;
    }
}
