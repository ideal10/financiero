<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesDescuadradosCentroCosto;

use Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosCriteria;
use Modules\Contabilidad\TipoComprobanteCatalog;
use App\Query;
use mysqli;

/**
 * Builds the Comprobantes Descuadrados por Centro de Costo report from the
 * queries of the legacy screen (`cont-compdescuadradoscc.php`), run one
 * after the other over the active vouchers (`estado = '1'`) of the period,
 * optionally of one voucher type matched with LIKE:
 *
 * 1. the lines of each voucher grouped by cost center, kept when their
 *    debits and credits, each rounded to cents, differ or when the cost
 *    center is not two characters long, with their debits and credits;
 * 2. one row for each voucher with a line of blank account, with the debit
 *    and credit of one of its lines;
 * 3. one row for each voucher with no lines, with no amounts.
 *
 * The totals add the rows of the first two lists. The legacy screen
 * overwrote its end date with the one the form posted (dd/mm/yyyy) after the
 * first query, so the second and third compared the dates against a value
 * the database cannot read as a date and never found a voucher. They run the
 * same way here. Every legacy quirk is kept (see
 * docs/es/comprobantes-descuadrados-centro-costo.md); each has its own test.
 */
final class ComprobantesDescuadradosCentroCostoCalculator
{
    /**
     * The page that reflects each voucher type again, from the legacy
     * screen's switch.
     */
    private const array REFLECT_PAGES = [
        '5' => 'cont-recibocaja-reflejar.php',
        '17' => 'cont-pagonominaver-reflejar.php',
        '6' => 'cont-girarcheques-reflejar.php',
        '2' => 'cont-recaudos-reflejar.php',
        '11' => 'cont-egreso-reflejar.php',
        '31' => 'cont-exentos-reflejar.php',
        '26' => 'cont-sinrecaudos-reflejar.php',
        '4' => 'cont-liquidarnomina-regrabar.php',
        '20' => 'cont-sinsituacion-reflejar.php',
        '21' => 'cont-buscasinsituacionegreso.php',
        '3' => 'cont-industriaver-reflejar.php',
        '12' => 'cont-pagoterceros-reflejar.php',
        '14' => 'cont-recaudotransferencia-reflejar.php',
        '28' => 'cont-recaudotransferencialiquidar-reflejar.php',
    ];

    private readonly TipoComprobanteCatalog $catalog;

    /** @var array<string, string> */
    private array $voucherTypeNames = [];

    public function __construct(private readonly mysqli $entity)
    {
        $this->catalog = new TipoComprobanteCatalog($entity);
    }

    public function calculate(ComprobantesDescuadradosCriteria $criteria): ComprobantesDescuadradosCentroCostoResult
    {
        $voucherTypeFilter = $criteria->voucherType === '' ? '' : ' AND comprobante_cab.tipo_comp LIKE ?';
        $parameters = [$criteria->dateFrom, $criteria->dateTo];
        if ($criteria->voucherType !== '') {
            $parameters[] = $criteria->voucherType;
        }

        $entries = [];
        $totalDebits = 0.0;
        $totalCredits = 0.0;

        /*
         * The legacy switch only set the page for the types it knew, so a
         * voucher of another type kept the page of the row before it, and
         * the first one had none.
         */
        $reflectPage = '';
        $rows = Query::select(
            $this->entity,
            "SELECT DISTINCT comprobante_det.id_comp, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_cab.concepto,
                    SUM(comprobante_det.valdebito) AS debit, SUM(comprobante_det.valcredito) AS credit, comprobante_det.centrocosto
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1'{$voucherTypeFilter}
              GROUP BY comprobante_det.id_comp, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.centrocosto
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo",
            $parameters,
        );
        foreach ($rows as $row) {
            $debit = (float) $row['debit'];
            $credit = (float) $row['credit'];
            $costCenter = (string) $row['centrocosto'];
            if (round($debit, 2) == round($credit, 2) && strlen($costCenter) === 2) {
                continue;
            }
            $type = (string) $row['tipo_comp'];
            $reflectPage = self::REFLECT_PAGES[$type] ?? $reflectPage;
            $voucherType = $this->voucherType($type);
            $entries[] = new ComprobantesDescuadradosCentroCostoEntry(
                issue: DescuadreCentroCosto::CostCenter,
                voucherTypeName: $voucherType['name'],
                voucherTypeCode: $voucherType['code'],
                voucherCategory: $voucherType['category'],
                voucherNumber: (string) $row['numerotipo'],
                date: (string) $row['fecha'],
                concept: (string) $row['concepto'],
                costCenter: $costCenter,
                debit: $debit,
                credit: $credit,
                reflectPage: $reflectPage,
            );
            $totalDebits += $debit;
            $totalCredits += $credit;
        }

        $parameters[1] = implode('/', array_reverse(explode('-', $criteria->dateTo)));
        $rows = Query::select(
            $this->entity,
            "SELECT DISTINCT comprobante_det.id_comp, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_cab.concepto,
                    comprobante_det.valdebito, comprobante_det.valcredito, comprobante_det.cuenta
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1' AND comprobante_det.cuenta = ''{$voucherTypeFilter}
              GROUP BY comprobante_det.id_comp, comprobante_cab.tipo_comp, comprobante_cab.numerotipo
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo",
            $parameters,
        );
        foreach ($rows as $row) {
            $debit = (float) $row['valdebito'];
            $credit = (float) $row['valcredito'];
            $entries[] = new ComprobantesDescuadradosCentroCostoEntry(
                issue: DescuadreCentroCosto::BlankAccount,
                voucherTypeName: $this->voucherType((string) $row['tipo_comp'])['name'],
                voucherTypeCode: '',
                voucherCategory: '',
                voucherNumber: (string) $row['numerotipo'],
                date: (string) $row['fecha'],
                concept: (string) $row['concepto'],
                costCenter: '',
                debit: $debit,
                credit: $credit,
                account: (string) $row['cuenta'],
            );
            $totalDebits += $debit;
            $totalCredits += $credit;
        }

        $rows = Query::select(
            $this->entity,
            "SELECT comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_cab.concepto,
                    COUNT(comprobante_det.cuenta) AS line_count, comprobante_cab.estado
               FROM comprobante_cab
               LEFT JOIN comprobante_det ON comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
              WHERE comprobante_cab.fecha BETWEEN ? AND ? AND comprobante_cab.estado = '1'{$voucherTypeFilter}
              GROUP BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo",
            $parameters,
        );
        foreach ($rows as $row) {
            if ((int) $row['line_count'] > 0) {
                continue;
            }
            $entries[] = new ComprobantesDescuadradosCentroCostoEntry(
                issue: DescuadreCentroCosto::NoLines,
                voucherTypeName: $this->voucherTypeName((string) $row['tipo_comp']),
                voucherTypeCode: '',
                voucherCategory: '',
                voucherNumber: (string) $row['numerotipo'],
                date: (string) $row['fecha'],
                concept: (string) $row['concepto'],
                costCenter: '',
                debit: 0.0,
                credit: 0.0,
                status: (string) $row['estado'],
            );
        }

        return new ComprobantesDescuadradosCentroCostoResult($entries, $totalDebits, $totalCredits);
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
            $row = Query::select($this->entity, 'SELECT nombre FROM tipo_comprobante WHERE codigo = ?', [$type])[0] ?? null;
            $this->voucherTypeNames[$type] = (string) ($row['nombre'] ?? '');
        }

        return $this->voucherTypeNames[$type];
    }
}
