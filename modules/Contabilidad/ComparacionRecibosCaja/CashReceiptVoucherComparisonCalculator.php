<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRecibosCaja;

use Modules\Contabilidad\ComparacionBancoEgreso\DisbursementComparisonCriteria;
use App\Query;
use App\TenantNetwork;
use Closure;
use mysqli;
use RuntimeException;

/**
 * Builds the Comparar recibo de ingreso (recibo de caja) and recaudo servicios
 * públicos - contabilidad reports with the queries of the legacy screens
 * (`adm-reciboscaja-cont.php` and `cont-recibocajasp-cont.php`): each receipt
 * of the period next to the debit of its voucher, found by voucher type (see
 * CashReceiptVoucherSource) and receipt number. One query reads the voucher
 * header status and the sums of its lines of accounts starting with 11.
 *
 * Per source, as the legacy screens did:
 *
 * - cash receipts (`tesoreciboscaja`): the receipts dated between both days
 *   (inclusive), without the ones of a fixed list when the tenant network has
 *   the entity they were mistyped for (see EXCLUDED_RECEIPTS). The voucher is
 *   type 5, its status is S when it is 1 and N otherwise (also when there is
 *   no voucher), and the difference is the receipt's value minus the voucher's
 *   debit plus its credit, each rounded to whole pesos;
 * - public services (`servreciboscaja`): the same, with the concept in
 *   `recaudado`, voucher type 30, no exclusion, and the difference is the
 *   receipt's value minus the voucher's debit.
 *
 * The receipts are not sorted: the legacy query had no ORDER BY, so they come
 * as the server groups them. What the screen prints (value, debit and
 * difference) is rounded to whole pesos. The status (see
 * CashReceiptVoucherComparisonStatus) and the legacy quirks (see
 * docs/es/comparar-recibos-caja-contabilidad.md) are kept; each has its own
 * test.
 */
final class CashReceiptVoucherComparisonCalculator
{
    /** The receipts the legacy cash receipt page left out, where the tenant network has the entity below. */
    public const array EXCLUDED_RECEIPTS = [1188, 1189, 2442, 2443, 3208, 3209];

    /** The database of the entity whose receipts are excluded. */
    public const string EXCLUSION_DATABASE = 'u657666394_alcaldiarosa';

    /**
     * @param  Closure(): bool|null  $exclusionResolver  whether the excluded receipts apply; by default, whether the tenant network has the entity's database, as the legacy page read it
     */
    public function __construct(private readonly mysqli $entity, private readonly ?Closure $exclusionResolver = null)
    {
    }

    /**
     * @return list<CashReceiptVoucherComparisonEntry>
     */
    public function calculate(CashReceiptVoucherSource $source, DisbursementComparisonCriteria $criteria): array
    {
        $category = $this->voucherCategory($source);

        return array_map(fn (array $receipt): CashReceiptVoucherComparisonEntry => $this->entry($source, $category, $receipt), $this->receipts($source, $criteria));
    }

    /**
     * The receipts of the period. Not every entity has the table or the
     * columns (the public services receipts exist only where the entity has
     * public services): the legacy pages ignored the failed query and listed
     * nothing, and so does this.
     *
     * @return list<array<string, mixed>>
     */
    private function receipts(CashReceiptVoucherSource $source, DisbursementComparisonCriteria $criteria): array
    {
        try {
            return Query::select($this->entity, $this->receiptsSql($source), [$criteria->dateFrom, $criteria->dateTo]);
        } catch (RuntimeException) {
            return [];
        }
    }

    /**
     * The legacy query, kept as it is: it groups by the receipt id and selects
     * columns that are not in the group, which a server running
     * ONLY_FULL_GROUP_BY rejects (the production servers do not).
     */
    private function receiptsSql(CashReceiptVoucherSource $source): string
    {
        if ($source === CashReceiptVoucherSource::PublicServiceReceipt) {
            return 'SELECT T.id_recibos, T.valor, T.estado, T.id_comp, T.recaudado FROM servreciboscaja T WHERE T.fecha >= ? AND T.fecha <= ? GROUP BY T.id_recibos';
        }

        $exclusion = $this->isExclusionApplied() ? ' AND T.id_recibos NOT IN ('.implode(', ', self::EXCLUDED_RECEIPTS).')' : '';

        return "SELECT T.id_recibos, T.valor, T.estado, T.id_comp, T.descripcion FROM tesoreciboscaja T WHERE T.fecha >= ? AND T.fecha <= ?{$exclusion} GROUP BY T.id_recibos";
    }

    /**
     * @param  array<string, mixed>  $receipt
     */
    private function entry(CashReceiptVoucherSource $source, string $category, array $receipt): CashReceiptVoucherComparisonEntry
    {
        $documentId = (string) $receipt['id_recibos'];
        $isCashReceipt = $source === CashReceiptVoucherSource::CashReceipt;
        $treasuryStatus = (string) ($receipt['estado'] ?? '');

        $sums = Query::select($this->entity, $this->voucherSql($isCashReceipt), [$documentId, $source->voucherType()])[0] ?? [];
        $debit = (float) ($sums['debit'] ?? 0);
        $credit = (float) ($sums['credit'] ?? 0);

        /* The status is 1 as a loose comparison of strings, as the legacy page read it. */
        $isVoucherActive = ($sums['voucher_status'] ?? null) == '1';

        $treasuryAmount = round((float) $receipt['valor']);
        $voucherAmount = round($debit);
        $difference = $isCashReceipt ? $treasuryAmount - $voucherAmount + round($credit) : $treasuryAmount - $voucherAmount;

        return new CashReceiptVoucherComparisonEntry(
            documentId: $documentId,
            concept: (string) ($receipt[$isCashReceipt ? 'descripcion' : 'recaudado'] ?? ''),
            treasuryStatus: $treasuryStatus,
            isVoucherActive: $isVoucherActive,
            treasuryAmount: $treasuryAmount,
            voucherAmount: $voucherAmount,
            difference: $difference,
            status: CashReceiptVoucherComparisonStatus::resolve($source, $treasuryStatus, $isVoucherActive, $difference),
            isAnnulledText: $source->hasAnnulledText() && $treasuryStatus === 'N',
            voucherType: $source->openedVoucherType(),
            voucherCategory: $category,
        );
    }

    /**
     * The legacy voucher query, kept as it is: the sums of the lines joined to
     * their headers, with the status of whichever header the server reads
     * first (the public services one leaves the credit out).
     */
    private function voucherSql(bool $isCashReceipt): string
    {
        $credit = $isCashReceipt ? ', SUM(C.valcredito) AS credit' : '';

        return "SELECT C.numerotipo, SUM(C.valdebito) AS debit, C.cuenta, T.estado AS voucher_status{$credit}
                  FROM comprobante_det C, comprobante_cab T
                 WHERE T.numerotipo = C.numerotipo AND T.tipo_comp = C.tipo_comp AND C.numerotipo = ? AND C.tipo_comp = ? AND LEFT(cuenta, 2) = '11'";
    }

    /**
     * The category (`tipo_comprobante.id_cat`) of the voucher type the double
     * click opens; blank when the type is not catalogued, as the legacy double
     * click then did nothing.
     */
    private function voucherCategory(CashReceiptVoucherSource $source): string
    {
        $type = Query::select($this->entity, 'SELECT id_cat FROM tipo_comprobante WHERE codigo = ?', [$source->openedVoucherType()])[0] ?? null;

        return (string) ($type['id_cat'] ?? '');
    }

    private function isExclusionApplied(): bool
    {
        return $this->exclusionResolver !== null
            ? ($this->exclusionResolver)()
            : TenantNetwork::members(['database' => self::EXCLUSION_DATABASE]) !== [];
    }
}
