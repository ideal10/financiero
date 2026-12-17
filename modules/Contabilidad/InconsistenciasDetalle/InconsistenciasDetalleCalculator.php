<?php

declare(strict_types=1);

namespace Modules\Contabilidad\InconsistenciasDetalle;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\ComprobanteReportCriteria;
use Modules\Contabilidad\TipoComprobanteCatalog;
use App\Query;
use mysqli;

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
 * docs/es/comprobantes-sin-cuenta-anulados.md); each has its own test.
 */
final class InconsistenciasDetalleCalculator
{
    private readonly TipoComprobanteCatalog $catalog;

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $entity)
    {
        $this->catalog = new TipoComprobanteCatalog($entity);
        $this->names = new LegacyNames($entity);
    }

    public function withoutAccount(ComprobanteReportCriteria $criteria): InconsistenciasDetalleResult
    {
        [$typeFilter, $parameters] = $this->filters($criteria);

        $rows = Query::select(
            $this->entity,
            "SELECT * FROM comprobante_det, comprobante_cab
              WHERE (comprobante_det.cuenta = '' OR comprobante_det.cuenta = 'N/A' OR comprobante_det.cuenta = 'Sin Cuenta')
                AND comprobante_cab.estado = '1'
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp
                AND comprobante_cab.fecha BETWEEN ? AND ?{$typeFilter}
              GROUP BY comprobante_det.numerotipo, comprobante_det.tipo_comp",
            $parameters,
        );

        return $this->result($rows, conceptColumn: 'concepto', withTotals: false);
    }

    public function annulled(ComprobanteReportCriteria $criteria): InconsistenciasDetalleResult
    {
        [$typeFilter, $parameters] = $this->filters($criteria);

        $rows = Query::select(
            $this->entity,
            "SELECT * FROM comprobante_det, comprobante_cab
              WHERE (comprobante_cab.estado = '0' OR comprobante_det.estado = '0')
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp
                AND comprobante_cab.fecha BETWEEN ? AND ?{$typeFilter}
              GROUP BY comprobante_cab.numerotipo, comprobante_cab.tipo_comp",
            $parameters,
        );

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
     * @return array{0: string, 1: list<string>}
     */
    private function filters(ComprobanteReportCriteria $criteria): array
    {
        $parameters = [$criteria->dateFrom, $criteria->dateTo];
        if ($criteria->voucherType === '') {
            return ['', $parameters];
        }
        $parameters[] = $criteria->voucherType;

        return [' AND comprobante_det.tipo_comp = ?', $parameters];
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
