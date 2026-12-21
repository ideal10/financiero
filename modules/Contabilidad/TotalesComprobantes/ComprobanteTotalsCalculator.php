<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TotalesComprobantes;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\ComprobanteReportCriteria;
use Modules\Contabilidad\TipoComprobanteCatalog;

/**
 * Builds the Comprobantes incompletos (`cont-compincompleto.php`) and
 * Comprobantes completos (`cont-compcompleto.php`) reports with the queries
 * of those screens: the active vouchers (`estado = '1'`) of the period,
 * sorted only by type, each compared with the sum of its lines.
 *
 * - incomplete(): its stored totals differ from the sum of all its lines,
 *   annulled lines included, and it has lines;
 * - complete(): the debits and credits of its active lines are equal, which
 *   includes the vouchers with no active lines; types 1, 2, 3, 4, 5, 10 and
 *   11 are left out.
 *
 * The lines are added up voucher by voucher, as the legacy screens did, so
 * the sums (and the comparisons made with them) are the same to the last
 * digit. The legacy screens failed when a voucher type was chosen; here the
 * type filter works. The other quirks are kept (see
 * docs/es/contabilidad/comprobantes-incompletos-completos.md); each has its own test.
 */
final class ComprobanteTotalsCalculator
{
    /**
     * The incomplete vouchers screen reflected the type 6 vouchers on
     * another page than the other reports.
     */
    private const array INCOMPLETE_REFLECT_PAGES = ['6' => 'cont-egresos-multicuenta-reflejarccpet.php'] + TipoComprobanteCatalog::REFLECT_PAGES;

    /**
     * The types the complete vouchers screen left out, as it wrote them:
     * '11x' is compared with the type as a number, so it leaves out type 11.
     */
    private const array COMPLETE_EXCLUDED_TYPES = ['1', '2', '3', '4', '5', '10', '11x'];

    private readonly TipoComprobanteCatalog $catalog;

    public function __construct(private readonly Connection $db)
    {
        $this->catalog = new TipoComprobanteCatalog($db);
    }

    public function incomplete(ComprobanteReportCriteria $criteria): ComprobanteTotalsResult
    {
        $entries = [];
        $totals = [0.0, 0.0, 0.0, 0.0];
        foreach ($this->vouchers($criteria, []) as $row) {
            [$lineDebit, $lineCredit] = $this->sum($row, activeLinesOnly: false);
            $headerDebit = (float) $row['total_debito'];
            $headerCredit = (float) $row['total_credito'];
            if ($lineCredit === null || ($headerDebit == $lineDebit && $headerCredit == $lineCredit)) {
                continue;
            }

            $flagged = ($headerDebit < $lineDebit || $headerCredit < $lineCredit) && $headerDebit != 0;
            $entries[] = $this->entry($row, $headerDebit, $headerCredit, $lineDebit, $lineCredit, $flagged, self::INCOMPLETE_REFLECT_PAGES, orderedByCode: false);
            $totals[0] += $headerDebit;
            $totals[1] += $headerCredit;
            $totals[2] += (float) $lineDebit;
            $totals[3] += $lineCredit;
        }

        return new ComprobanteTotalsResult($entries, ...$totals);
    }

    public function complete(ComprobanteReportCriteria $criteria): ComprobanteTotalsResult
    {
        $entries = [];
        $totals = [0.0, 0.0];
        foreach ($this->vouchers($criteria, self::COMPLETE_EXCLUDED_TYPES) as $row) {
            [$lineDebit, $lineCredit] = $this->sum($row, activeLinesOnly: true);
            if ($lineDebit != $lineCredit) {
                continue;
            }

            $entries[] = $this->entry($row, (float) $row['total_debito'], (float) $row['total_credito'], $lineDebit, $lineCredit, false, TipoComprobanteCatalog::REFLECT_PAGES, orderedByCode: true);
            $totals[0] += (float) $lineDebit;
            $totals[1] += (float) $lineCredit;
        }

        return new ComprobanteTotalsResult($entries, 0.0, 0.0, ...$totals);
    }

    /**
     * The active voucher types for the filter: by name for the incomplete
     * vouchers, by code for the complete ones, as their selects listed them.
     *
     * @return list<array{code: string, name: string}>
     */
    public function voucherTypes(bool $byCode = false): array
    {
        return $this->catalog->activeTypes($byCode);
    }

    /**
     * The active vouchers of the period, sorted only by type as the legacy
     * query did, so within a type they come in the order the database reads
     * them.
     *
     * @param  list<string>  $excludedTypes
     * @return list<array<string, mixed>>
     */
    private function vouchers(ComprobanteReportCriteria $criteria, array $excludedTypes): array
    {
        $query = $this->db->table('comprobante_cab as cab')
            ->select('cab.tipo_comp', 'cab.numerotipo', 'cab.fecha', 'cab.concepto', 'cab.total_debito', 'cab.total_credito')
            ->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo]);
        foreach ($excludedTypes as $type) {
            $query->where('cab.tipo_comp', '!=', $type);
        }
        if ($criteria->voucherType !== '') {
            $query->where('cab.tipo_comp', $criteria->voucherType);
        }

        return $query->where('cab.estado', '1')
            ->orderBy('cab.tipo_comp')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();
    }

    /**
     * Adds up one voucher's lines, as the legacy screens did for each
     * voucher.
     *
     * @param  array<string, mixed>  $voucher
     * @return array{0: float|null, 1: float|null}
     */
    private function sum(array $voucher, bool $activeLinesOnly): array
    {
        $row = (array) $this->db->table('comprobante_det as det')
            ->selectRaw('SUM(det.valdebito) AS debit, SUM(det.valcredito) AS credit')
            ->where('det.tipo_comp', (string) $voucher['tipo_comp'])
            ->where('det.numerotipo', (string) $voucher['numerotipo'])
            ->when($activeLinesOnly, fn (Builder $query): Builder => $query->where('det.estado', '1'))
            ->get()
            ->first();

        return [($row['debit'] ?? null) === null ? null : (float) $row['debit'], ($row['credit'] ?? null) === null ? null : (float) $row['credit']];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, string>  $reflectPages
     */
    private function entry(array $row, float $headerDebit, float $headerCredit, ?float $lineDebit, ?float $lineCredit, bool $flagged, array $reflectPages, bool $orderedByCode): ComprobanteTotalsEntry
    {
        $type = (string) $row['tipo_comp'];
        $voucherType = $this->catalog->byNumericCode($type, $orderedByCode);

        return new ComprobanteTotalsEntry(
            voucherTypeName: $voucherType['name'],
            voucherTypeCode: $voucherType['code'],
            voucherCategory: $voucherType['category'],
            voucherNumber: (string) $row['numerotipo'],
            date: (string) $row['fecha'],
            concept: (string) $row['concepto'],
            headerDebit: $headerDebit,
            headerCredit: $headerCredit,
            lineDebit: $lineDebit,
            lineCredit: $lineCredit,
            flagged: $flagged,
            reflectPage: $reflectPages[$type] ?? '',
        );
    }
}
