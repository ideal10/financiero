<?php

declare(strict_types=1);

namespace Modules\Contabilidad\InconsistenciasDetalle;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\ComprobanteReportCriteria;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\TipoComprobanteCatalog;

/**
 * Builds the Comprobantes sin cuenta contable (`cont-compsincuenta.php`) and
 * Comprobantes anulados (`cont-companulados.php`) reports with the queries of
 * those screens: the lines joined with their voucher, grouped by voucher with
 * no aggregate, so each voucher comes with the first matching line the
 * database reads, in the order the grouping leaves them (number, then type).
 *
 * - withoutAccount(): lines of blank, 'N/A' or 'Sin Cuenta' account of the
 *   active vouchers, whatever the line's status;
 * - annulled(): the annulled vouchers, and the active ones with an annulled
 *   line; a voucher with no lines never shows.
 *
 * The queries select every column, as the legacy ones did, so the database
 * reads the rows the same way and returns the same line. The legacy screens
 * showed the voucher number as the date and an internal id as the concept
 * (vouchers without account) and a line's cadastral code as the date
 * (annulled vouchers); here those columns show the voucher's date and
 * concept. The other quirks are kept (see
 * docs/es/contabilidad/comprobantes-sin-cuenta-anulados.md); each has its own test.
 */
final class InconsistenciasDetalleCalculator
{
    private readonly TipoComprobanteCatalog $catalog;

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
        $this->catalog = new TipoComprobanteCatalog($db);
    }

    public function withoutAccount(ComprobanteReportCriteria $criteria): InconsistenciasDetalleResult
    {
        $rows = $this->linesWithVoucher()
            ->where(fn (Builder $query): Builder => $query->where('comprobante_det.cuenta', '')->orWhere('comprobante_det.cuenta', 'N/A')->orWhere('comprobante_det.cuenta', 'Sin Cuenta'))
            ->where('comprobante_cab.estado', '1')
            ->whereColumn('comprobante_det.numerotipo', 'comprobante_cab.numerotipo')
            ->whereColumn('comprobante_det.tipo_comp', 'comprobante_cab.tipo_comp')
            ->whereBetween('comprobante_cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
            ->when($criteria->voucherType !== '', fn (Builder $query): Builder => $query->where('comprobante_det.tipo_comp', $criteria->voucherType))
            ->groupBy('comprobante_det.numerotipo', 'comprobante_det.tipo_comp')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

        return $this->result($rows, conceptColumn: 'concepto', withTotals: false);
    }

    public function annulled(ComprobanteReportCriteria $criteria): InconsistenciasDetalleResult
    {
        $rows = $this->linesWithVoucher()
            ->where(fn (Builder $query): Builder => $query->where('comprobante_cab.estado', '0')->orWhere('comprobante_det.estado', '0'))
            ->whereColumn('comprobante_det.numerotipo', 'comprobante_cab.numerotipo')
            ->whereColumn('comprobante_det.tipo_comp', 'comprobante_cab.tipo_comp')
            ->whereBetween('comprobante_cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
            ->when($criteria->voucherType !== '', fn (Builder $query): Builder => $query->where('comprobante_det.tipo_comp', $criteria->voucherType))
            ->groupBy('comprobante_cab.numerotipo', 'comprobante_cab.tipo_comp')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

        return $this->result($rows, conceptColumn: 'detalle', withTotals: true);
    }

    /**
     * The active voucher types for the filter, by name, as the legacy select
     * listed them.
     *
     * @return list<array{code: string, name: string}>
     */
    public function voucherTypes(): array
    {
        return $this->catalog->activeTypes();
    }

    /**
     * Every column of the lines and of their vouchers, from the legacy
     * `FROM comprobante_det, comprobante_cab`.
     */
    private function linesWithVoucher(): Builder
    {
        return $this->db->query()->fromRaw('comprobante_det, comprobante_cab');
    }

    /**
     * Maps the joined rows; with SELECT *, the voucher's columns of the same
     * name (id_comp, estado, tipo_comp, numerotipo) take the line's place,
     * and the type and number are the same in both.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function result(array $rows, string $conceptColumn, bool $withTotals): InconsistenciasDetalleResult
    {
        $entries = [];
        $debit = 0.0;
        $credit = 0.0;
        foreach ($rows as $row) {
            $type = (string) $row['tipo_comp'];
            $voucherType = $this->catalog->activeByCode($type);
            $thirdParty = (string) $row['tercero'];
            $entry = new InconsistenciasDetalleEntry(
                voucherTypeName: $voucherType['name'],
                voucherTypeCode: $voucherType['code'],
                voucherCategory: $voucherType['category'],
                voucherNumber: (string) $row['numerotipo'],
                date: (string) $row['fecha'],
                concept: (string) $row[$conceptColumn],
                account: (string) $row['cuenta'],
                thirdParty: $thirdParty,
                thirdPartyName: $this->names->thirdParty($thirdParty),
                debit: (float) $row['valdebito'],
                credit: (float) $row['valcredito'],
                reflectPage: TipoComprobanteCatalog::REFLECT_PAGES[$type] ?? '',
            );
            $entries[] = $entry;
            if ($withTotals) {
                $debit += $entry->debit;
                $credit += $entry->credit;
            }
        }

        return new InconsistenciasDetalleResult($entries, $debit, $credit);
    }
}
