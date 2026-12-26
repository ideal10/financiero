<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesSinContabilizacion;

use Modules\Contabilidad\TipoComprobanteCatalog;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Builds the Comprobantes sin contabilización report with the queries of the
 * legacy screen (`cont-comprobantessincontabilizacion.php`), over the active
 * vouchers (`estado = '1'`) of the period, optionally of one voucher type,
 * leaving out those whose concept starts with "ESTE DOCUMENTO NO REQUIERE
 * CAUSACION CONTABLE":
 *
 * - by default, the vouchers with no lines at all;
 * - with "Comprobantes en cero", the query of the vouchers with a line of
 *   zero debit and credit. It adds the lines up with no GROUP BY, so it
 *   returns a single row and the report lists one voucher at most: whichever
 *   the database reads first.
 *
 * The legacy quirks are kept (see docs/es/contabilidad/comprobantes-sin-contabilizacion.md);
 * each has its own test.
 */
final class ComprobantesSinContabilizacionCalculator
{
    private const string NO_POSTING_NEEDED = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE%';

    /**
     * The page that reflects each voucher type again, from the legacy
     * screen's switch; any other type had '#', which opened nothing.
     */
    private const array REFLECT_PAGES = [
        '5' => 'contabilidad/herramientas/reflejar/recibo-caja/ver',
        '17' => 'cont-pagonominaver-reflejar.php',
        '6' => 'cont-girarcheques-reflejar.php',
        '2' => 'cont-recaudos-reflejar.php',
        '11' => 'cont-egreso-reflejar.php',
        '31' => 'cont-exentos-reflejar.php',
        '26' => 'contabilidad/herramientas/liquidacion-ingresos-internos/ver',
        '4' => 'cont-liquidarnomina-regrabar.php',
        '20' => 'cont-sinsituacion-reflejar.php',
        '21' => 'cont-buscasinsituacionegreso.php',
        '3' => 'cont-industriaver-reflejar.php',
        '12' => 'contabilidad/herramientas/pago-recaudo-terceros/ver',
        '14' => 'cont-recaudotransferencia-reflejar.php',
        '28' => 'contabilidad/herramientas/liquidacion-transferencia/ver',
    ];

    private readonly TipoComprobanteCatalog $catalog;

    public function __construct(private readonly Connection $db)
    {
        $this->catalog = new TipoComprobanteCatalog($db);
    }

    /**
     * @return list<ComprobantesSinContabilizacionEntry>
     */
    public function calculate(ComprobantesSinContabilizacionCriteria $criteria): array
    {
        if ($criteria->zeroVouchers) {
            $rows = $this->db->query()
                ->fromRaw('comprobante_cab cab, comprobante_det det')
                ->select('cab.tipo_comp', 'cab.numerotipo', 'cab.fecha', 'cab.concepto', 'cab.total_debito', 'cab.total_credito')
                ->selectRaw('SUM(det.valcredito) AS credit, SUM(det.valdebito) AS debit')
                ->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
                ->when($criteria->voucherType !== '', fn (Builder $query): Builder => $query->where('cab.tipo_comp', $criteria->voucherType))
                ->where('cab.estado', '1')
                ->whereColumn('det.numerotipo', 'cab.numerotipo')
                ->whereColumn('det.tipo_comp', 'cab.tipo_comp')
                ->where(fn (Builder $query): Builder => $query->where('det.valdebito', 0)->orWhere('det.valdebito', 'N/A'))
                ->where(fn (Builder $query): Builder => $query->where('det.valcredito', 0)->orWhere('det.valcredito', 'N/A'))
                ->where('cab.concepto', 'not like', self::NO_POSTING_NEEDED)
                ->when($criteria->excludesReceipt916, fn (Builder $query): Builder => $query->where('cab.tipo_comp', '!=', 5)->where('cab.numerotipo', '!=', 916))
                ->orderBy('cab.tipo_comp')
                ->orderBy('cab.numerotipo')
                ->get()
                ->map(fn (object $row): array => (array) $row)
                ->all();
            /*
             * With no matching line the sum is NULL, which the legacy
             * `== '0'` did not take as zero.
             */
            $rows = array_values(array_filter($rows, fn (array $row): bool => $row['credit'] !== null && (float) $row['credit'] == 0));
        } else {
            $rows = $this->db->table('comprobante_cab as cab')
                ->select('cab.tipo_comp', 'cab.numerotipo', 'cab.fecha', 'cab.concepto', 'cab.total_debito', 'cab.total_credito')
                ->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
                ->when($criteria->voucherType !== '', fn (Builder $query): Builder => $query->where('cab.tipo_comp', $criteria->voucherType))
                ->where('cab.estado', '1')
                ->whereNotExists(function (Builder $query): void {
                    $query->from('comprobante_det as det')
                        ->whereColumn('cab.numerotipo', 'det.numerotipo')
                        ->whereColumn('cab.tipo_comp', 'det.tipo_comp');
                })
                ->where('cab.concepto', 'not like', self::NO_POSTING_NEEDED)
                ->when($criteria->excludesReceipt916, fn (Builder $query): Builder => $query->where('cab.tipo_comp', '!=', 5)->where('cab.numerotipo', '!=', 916))
                ->orderBy('cab.tipo_comp')
                ->orderBy('cab.numerotipo')
                ->get()
                ->map(fn (object $row): array => (array) $row)
                ->all();
        }

        return array_map(function (array $row): ComprobantesSinContabilizacionEntry {
            $type = (string) $row['tipo_comp'];
            $voucherType = $this->voucherType($type);

            return new ComprobantesSinContabilizacionEntry(
                voucherTypeName: $voucherType['name'],
                voucherTypeCode: $voucherType['code'],
                voucherCategory: $voucherType['category'],
                voucherNumber: (string) $row['numerotipo'],
                date: (string) $row['fecha'],
                concept: (string) $row['concepto'],
                reflectPage: self::REFLECT_PAGES[$type] ?? '',
            );
        }, $rows);
    }

    /**
     * The active voucher types for the screen's filter, by name, as the
     * legacy select listed them.
     *
     * @return list<array{code: string, name: string}>
     */
    public function voucherTypes(): array
    {
        return $this->catalog->activeTypes();
    }

    /**
     * The voucher type as the legacy `codigo=$tipo` read it (see
     * TipoComprobanteCatalog::byNumericCode()).
     *
     * @return array{name: string, code: string, category: string}
     */
    private function voucherType(string $type): array
    {
        return $this->catalog->byNumericCode($type);
    }
}
