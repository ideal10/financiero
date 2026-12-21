<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRecibosCaja;

use App\TenantNetwork;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;

/**
 * Builds the Comparar recibo de ingreso (recibo de caja) and recaudo servicios
 * públicos - contabilidad reports with the queries of the legacy screens
 * (`adm-reciboscaja-cont.php` and `cont-recibocajasp-cont.php`): each receipt
 * of the period next to the debit of its voucher, found by voucher type (see
 * ComparacionRecibosCajaSource) and receipt number. One query reads the voucher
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
 * ComparacionRecibosCajaStatus) and the legacy quirks (see
 * docs/es/contabilidad/comparar-recibos-caja-contabilidad.md) are kept; each has its own
 * test.
 */
final class ComparacionRecibosCajaCalculator
{
    /** The receipts the legacy cash receipt page left out, where the tenant network has the entity below. */
    public const array EXCLUDED_RECEIPTS = [1188, 1189, 2442, 2443, 3208, 3209];

    /** The database of the entity whose receipts are excluded. */
    public const string EXCLUSION_DATABASE = 'u657666394_alcaldiarosa';

    /**
     * @param  Closure(): bool|null  $exclusionResolver  whether the excluded receipts apply; by default, whether the tenant network has the entity's database, as the legacy page read it
     */
    public function __construct(private readonly Connection $db, private readonly ?Closure $exclusionResolver = null)
    {
    }

    /**
     * @return list<ComparacionRecibosCajaEntry>
     */
    public function calculate(ComparacionRecibosCajaSource $source, ComparacionBancoEgresoCriteria $criteria): array
    {
        $category = $this->voucherCategory($source);

        return array_map(fn (array $receipt): ComparacionRecibosCajaEntry => $this->entry($source, $category, $receipt), $this->receipts($source, $criteria));
    }

    /**
     * The receipts of the period. Not every entity has the table or the
     * columns (the public services receipts exist only where the entity has
     * public services): the legacy pages ignored the failed query and listed
     * nothing, and so does this.
     *
     * @return list<array<string, mixed>>
     */
    private function receipts(ComparacionRecibosCajaSource $source, ComparacionBancoEgresoCriteria $criteria): array
    {
        try {
            return $this->receiptsQuery($source)
                ->where('T.fecha', '>=', $criteria->dateFrom)
                ->where('T.fecha', '<=', $criteria->dateTo)
                ->when(
                    $source === ComparacionRecibosCajaSource::CashReceipt && $this->isExclusionApplied(),
                    fn (Builder $query): Builder => $query->whereNotIn('T.id_recibos', self::EXCLUDED_RECEIPTS),
                )
                ->groupBy('T.id_recibos')
                ->get()
                ->map(fn (object $row): array => (array) $row)
                ->all();
        } catch (QueryException) {
            return [];
        }
    }

    /**
     * The legacy query, kept as it is: it groups by the receipt id and selects
     * columns that are not in the group, which a server running
     * ONLY_FULL_GROUP_BY rejects (the production servers do not).
     */
    private function receiptsQuery(ComparacionRecibosCajaSource $source): Builder
    {
        if ($source === ComparacionRecibosCajaSource::PublicServiceReceipt) {
            return $this->db->table('servreciboscaja as T')->select('T.id_recibos', 'T.valor', 'T.estado', 'T.id_comp', 'T.recaudado');
        }

        return $this->db->table('tesoreciboscaja as T')->select('T.id_recibos', 'T.valor', 'T.estado', 'T.id_comp', 'T.descripcion');
    }

    /**
     * @param  array<string, mixed>  $receipt
     */
    private function entry(ComparacionRecibosCajaSource $source, string $category, array $receipt): ComparacionRecibosCajaEntry
    {
        $documentId = (string) $receipt['id_recibos'];
        $isCashReceipt = $source === ComparacionRecibosCajaSource::CashReceipt;
        $treasuryStatus = (string) ($receipt['estado'] ?? '');

        $sums = (array) $this->voucherQuery($isCashReceipt, $documentId, $source->voucherType())->get()->first();
        $debit = (float) ($sums['debit'] ?? 0);
        $credit = (float) ($sums['credit'] ?? 0);

        /* The status is 1 as a loose comparison of strings, as the legacy page read it. */
        $isVoucherActive = ($sums['voucher_status'] ?? null) == '1';

        $treasuryAmount = round((float) $receipt['valor']);
        $voucherAmount = round($debit);
        $difference = $isCashReceipt ? $treasuryAmount - $voucherAmount + round($credit) : $treasuryAmount - $voucherAmount;

        return new ComparacionRecibosCajaEntry(
            documentId: $documentId,
            concept: (string) ($receipt[$isCashReceipt ? 'descripcion' : 'recaudado'] ?? ''),
            treasuryStatus: $treasuryStatus,
            isVoucherActive: $isVoucherActive,
            treasuryAmount: $treasuryAmount,
            voucherAmount: $voucherAmount,
            difference: $difference,
            status: ComparacionRecibosCajaStatus::resolve($source, $treasuryStatus, $isVoucherActive, $difference),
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
    private function voucherQuery(bool $isCashReceipt, string $documentId, string $voucherType): Builder
    {
        return $this->db->query()
            ->fromRaw('comprobante_det C, comprobante_cab T')
            ->select('C.numerotipo')
            ->selectRaw('SUM(C.valdebito) AS debit')
            ->addSelect('C.cuenta', 'T.estado as voucher_status')
            ->when($isCashReceipt, fn (Builder $query): Builder => $query->selectRaw('SUM(C.valcredito) AS credit'))
            ->whereColumn('T.numerotipo', 'C.numerotipo')
            ->whereColumn('T.tipo_comp', 'C.tipo_comp')
            ->where('C.numerotipo', $documentId)
            ->where('C.tipo_comp', $voucherType)
            ->whereRaw("LEFT(cuenta, 2) = '11'");
    }

    /**
     * The category (`tipo_comprobante.id_cat`) of the voucher type the double
     * click opens; blank when the type is not catalogued, as the legacy double
     * click then did nothing.
     */
    private function voucherCategory(ComparacionRecibosCajaSource $source): string
    {
        $type = $this->db->table('tipo_comprobante')->select('id_cat')->where('codigo', $source->openedVoucherType())->get()->first();

        return (string) ($type->id_cat ?? '');
    }

    private function isExclusionApplied(): bool
    {
        return $this->exclusionResolver !== null
            ? ($this->exclusionResolver)()
            : TenantNetwork::members(['database' => self::EXCLUSION_DATABASE]) !== [];
    }
}
