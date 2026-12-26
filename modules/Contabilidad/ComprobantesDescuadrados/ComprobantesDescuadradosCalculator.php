<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesDescuadrados;

use Modules\Contabilidad\TipoComprobanteCatalog;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * Builds the Comprobantes Descuadrados report the way the legacy screen
 * (`cont-compdescuadrados.php`) did, so both list the same rows. It runs the
 * legacy queries, one after the other, over the active vouchers
 * (`estado = '1'`) of the period, optionally of one voucher type matched with
 * LIKE:
 *
 * 1. the vouchers whose debits and credits, each rounded to cents, differ;
 * 2. one row for each voucher with a line of blank account, with the debit
 *    and credit of one of those lines, unbalanced or not;
 * 3. the vouchers with no lines, with no amounts.
 *
 * The legacy screen overwrote its end date with the one the form posted
 * (dd/mm/yyyy) after the first query, so the second and third compared the
 * dates against a value the database cannot read as a date and never found
 * a voucher. They run the same way here.
 *
 * The totals add the rows of the first two lists. Its quirks are kept as
 * they were (see docs/es/contabilidad/comprobantes-descuadrados.md); each has its own
 * test.
 */
final class ComprobantesDescuadradosCalculator
{
    /**
     * The page that reflects each voucher type again, from the legacy
     * screen's switch.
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

    /** @var array<string, string> */
    private array $voucherTypeNames = [];

    public function __construct(private readonly Connection $db)
    {
        $this->catalog = new TipoComprobanteCatalog($db);
    }

    public function calculate(ComprobantesDescuadradosCriteria $criteria): ComprobantesDescuadradosResult
    {
        $entries = [];
        $totalDebits = 0.0;
        $totalCredits = 0.0;

        /*
         * The legacy switch only set the page for the types it knew, so a
         * voucher of another type kept the page of the unbalanced voucher
         * before it, and the first one had none.
         */
        $reflectPage = '';
        $rows = $this->vouchers($criteria, $criteria->dateTo)
            ->distinct()
            ->select('comprobante_det.id_comp', 'comprobante_cab.tipo_comp', 'comprobante_cab.numerotipo', 'comprobante_cab.fecha', 'comprobante_cab.concepto')
            ->selectRaw('SUM(comprobante_det.valdebito) AS debit, SUM(comprobante_det.valcredito) AS credit')
            ->groupBy('comprobante_det.id_comp', 'comprobante_cab.tipo_comp', 'comprobante_cab.numerotipo')
            ->orderBy('comprobante_cab.tipo_comp')
            ->orderBy('comprobante_cab.numerotipo')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();
        foreach ($rows as $row) {
            $debit = (float) $row['debit'];
            $credit = (float) $row['credit'];
            if (round($debit, 2) == round($credit, 2)) {
                continue;
            }
            $type = (string) $row['tipo_comp'];
            $reflectPage = self::REFLECT_PAGES[$type] ?? $reflectPage;
            $voucherType = $this->voucherType($type);
            $entries[] = new ComprobantesDescuadradosEntry(
                issue: DescuadreComprobante::Unbalanced,
                voucherTypeName: $voucherType['name'],
                voucherTypeCode: $voucherType['code'],
                voucherCategory: $voucherType['category'],
                voucherNumber: (string) $row['numerotipo'],
                date: (string) $row['fecha'],
                concept: (string) $row['concepto'],
                debit: $debit,
                credit: $credit,
                reflectPage: $reflectPage,
            );
            $totalDebits += $debit;
            $totalCredits += $credit;
        }

        $postedEndDate = implode('/', array_reverse(explode('-', $criteria->dateTo)));
        $rows = $this->vouchers($criteria, $postedEndDate)
            ->distinct()
            ->select('comprobante_det.id_comp', 'comprobante_cab.tipo_comp', 'comprobante_cab.numerotipo', 'comprobante_cab.fecha', 'comprobante_cab.concepto', 'comprobante_det.valdebito', 'comprobante_det.valcredito', 'comprobante_det.cuenta')
            ->where('comprobante_det.cuenta', '')
            ->groupBy('comprobante_det.id_comp', 'comprobante_cab.tipo_comp', 'comprobante_cab.numerotipo')
            ->orderBy('comprobante_cab.tipo_comp')
            ->orderBy('comprobante_cab.numerotipo')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();
        foreach ($rows as $row) {
            $debit = (float) $row['valdebito'];
            $credit = (float) $row['valcredito'];
            $entries[] = new ComprobantesDescuadradosEntry(
                issue: DescuadreComprobante::BlankAccount,
                voucherTypeName: $this->voucherType((string) $row['tipo_comp'])['name'],
                voucherTypeCode: '',
                voucherCategory: '',
                voucherNumber: (string) $row['numerotipo'],
                date: (string) $row['fecha'],
                concept: (string) $row['concepto'],
                debit: $debit,
                credit: $credit,
                account: (string) $row['cuenta'],
            );
            $totalDebits += $debit;
            $totalCredits += $credit;
        }

        $rows = $this->db->table('comprobante_cab')
            ->select('comprobante_cab.tipo_comp', 'comprobante_cab.numerotipo', 'comprobante_cab.fecha', 'comprobante_cab.concepto')
            ->selectRaw('COUNT(comprobante_det.cuenta) AS line_count')
            ->addSelect('comprobante_cab.estado')
            ->leftJoin('comprobante_det', function (JoinClause $join): void {
                $join->on('comprobante_det.tipo_comp', '=', 'comprobante_cab.tipo_comp')
                    ->on('comprobante_det.numerotipo', '=', 'comprobante_cab.numerotipo');
            })
            ->whereBetween('comprobante_cab.fecha', [$criteria->dateFrom, $postedEndDate])
            ->where('comprobante_cab.estado', '1')
            ->when($criteria->voucherType !== '', fn (Builder $query): Builder => $query->where('comprobante_cab.tipo_comp', 'like', $criteria->voucherType))
            ->groupBy('comprobante_cab.tipo_comp', 'comprobante_cab.numerotipo')
            ->orderBy('comprobante_cab.tipo_comp')
            ->orderBy('comprobante_cab.numerotipo')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();
        foreach ($rows as $row) {
            if ((int) $row['line_count'] > 0) {
                continue;
            }
            $entries[] = new ComprobantesDescuadradosEntry(
                issue: DescuadreComprobante::NoLines,
                voucherTypeName: $this->voucherTypeName((string) $row['tipo_comp']),
                voucherTypeCode: '',
                voucherCategory: '',
                voucherNumber: (string) $row['numerotipo'],
                date: (string) $row['fecha'],
                concept: (string) $row['concepto'],
                debit: 0.0,
                credit: 0.0,
                status: (string) $row['estado'],
            );
        }

        return new ComprobantesDescuadradosResult($entries, $totalDebits, $totalCredits);
    }

    /**
     * The active vouchers' lines of the period joined to their headers, as the
     * legacy `FROM comprobante_cab, comprobante_det` read them, of the voucher
     * type when the criteria has one.
     */
    private function vouchers(ComprobantesDescuadradosCriteria $criteria, string $endDate): Builder
    {
        return $this->db->query()
            ->fromRaw('comprobante_cab, comprobante_det')
            ->whereBetween('comprobante_cab.fecha', [$criteria->dateFrom, $endDate])
            ->whereColumn('comprobante_det.tipo_comp', 'comprobante_cab.tipo_comp')
            ->whereColumn('comprobante_det.numerotipo', 'comprobante_cab.numerotipo')
            ->where('comprobante_cab.estado', '1')
            ->when($criteria->voucherType !== '', fn (Builder $query): Builder => $query->where('comprobante_cab.tipo_comp', 'like', $criteria->voucherType));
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

    /**
     * The name `buscacomprobante()` (funciones.inc) gave the vouchers with no
     * lines: the first voucher type whose code is the type as text.
     */
    private function voucherTypeName(string $type): string
    {
        if (! isset($this->voucherTypeNames[$type])) {
            $row = $this->db->table('tipo_comprobante')->select('nombre')->where('codigo', $type)->get()->first();
            $this->voucherTypeNames[$type] = (string) ($row->nombre ?? '');
        }

        return $this->voucherTypeNames[$type];
    }
}
