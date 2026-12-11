<?php

declare(strict_types=1);

namespace App\Accounting\UnbalancedVouchers;

use App\Query;
use mysqli;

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
 * they were (see docs/es/comprobantes-descuadrados.md); each has its own
 * test.
 */
final class UnbalancedVouchersCalculator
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

    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $voucherTypes = [];

    /** @var array<string, string> */
    private array $voucherTypeNames = [];

    public function __construct(private readonly mysqli $entity)
    {
    }

    public function calculate(UnbalancedVouchersCriteria $criteria): UnbalancedVouchersResult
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
         * voucher of another type kept the page of the unbalanced voucher
         * before it, and the first one had none.
         */
        $reflectPage = '';
        $rows = Query::select(
            $this->entity,
            "SELECT DISTINCT comprobante_det.id_comp, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_cab.concepto,
                    SUM(comprobante_det.valdebito) AS debit, SUM(comprobante_det.valcredito) AS credit
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1'{$voucherTypeFilter}
              GROUP BY comprobante_det.id_comp, comprobante_cab.tipo_comp, comprobante_cab.numerotipo
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo",
            $parameters,
        );
        foreach ($rows as $row) {
            $debit = (float) $row['debit'];
            $credit = (float) $row['credit'];
            if (round($debit, 2) == round($credit, 2)) {
                continue;
            }
            $type = (string) $row['tipo_comp'];
            $reflectPage = self::REFLECT_PAGES[$type] ?? $reflectPage;
            $voucherType = $this->voucherType($type);
            $entries[] = new UnbalancedVouchersEntry(
                issue: UnbalancedVoucherIssue::Unbalanced,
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
            $entries[] = new UnbalancedVouchersEntry(
                issue: UnbalancedVoucherIssue::BlankAccount,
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
            $entries[] = new UnbalancedVouchersEntry(
                issue: UnbalancedVoucherIssue::NoLines,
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

        return new UnbalancedVouchersResult($entries, $totalDebits, $totalCredits);
    }

    /**
     * The active voucher types for the screen's filter, by name, as the
     * legacy select listed them.
     *
     * @return list<array{code: string, name: string}>
     */
    public function voucherTypes(): array
    {
        return array_map(
            fn (array $row): array => ['code' => (string) $row['codigo'], 'name' => (string) $row['nombre']],
            Query::select($this->entity, "SELECT codigo, nombre FROM tipo_comprobante WHERE estado = 'S' ORDER BY nombre"),
        );
    }

    /**
     * The first voucher type whose code equals the type as a number, as the
     * legacy `codigo=$tipo` read it: its name, and the code and category the
     * voucher screen opens the voucher by. The legacy row wrote them as
     * JavaScript numbers, so a code or category that is not a number opens
     * nothing, and neither does a type with no row.
     *
     * @return array{name: string, code: string, category: string}
     */
    private function voucherType(string $type): array
    {
        if (! isset($this->voucherTypes[$type])) {
            $row = Query::select($this->entity, 'SELECT nombre, codigo, id_cat FROM tipo_comprobante WHERE codigo = ? + 0', [$type])[0] ?? null;
            $code = (string) ($row['codigo'] ?? '');
            $category = (string) ($row['id_cat'] ?? '');
            $opens = preg_match('/^\d+$/', $code) === 1 && preg_match('/^\d+$/', $category) === 1;
            $this->voucherTypes[$type] = [
                'name' => (string) ($row['nombre'] ?? ''),
                'code' => $opens ? (string) (int) $code : '',
                'category' => $opens ? (string) (int) $category : '',
            ];
        }

        return $this->voucherTypes[$type];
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
