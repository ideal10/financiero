<?php

declare(strict_types=1);

namespace App\Accounting\UnpostedVouchers;

use App\Query;
use mysqli;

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
 * The legacy quirks are kept (see docs/es/comprobantes-sin-contabilizacion.md);
 * each has its own test.
 */
final class UnpostedVouchersCalculator
{
    private const string NO_POSTING_NEEDED = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE%';

    /**
     * The page that reflects each voucher type again, from the legacy
     * screen's switch; any other type had '#', which opened nothing.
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

    public function __construct(private readonly mysqli $entity)
    {
    }

    /**
     * @return list<UnpostedVouchersEntry>
     */
    public function calculate(UnpostedVouchersCriteria $criteria): array
    {
        $parameters = [$criteria->dateFrom, $criteria->dateTo];
        $voucherTypeFilter = '';
        if ($criteria->voucherType !== '') {
            $voucherTypeFilter = ' AND cab.tipo_comp = ?';
            $parameters[] = $criteria->voucherType;
        }
        $parameters[] = self::NO_POSTING_NEEDED;
        $receipt916Filter = $criteria->excludesReceipt916 ? ' AND cab.tipo_comp != 5 AND cab.numerotipo != 916' : '';

        if ($criteria->zeroVouchers) {
            $rows = Query::select(
                $this->entity,
                "SELECT cab.tipo_comp, cab.numerotipo, cab.fecha, cab.concepto, cab.total_debito, cab.total_credito,
                        SUM(det.valcredito) AS credit, SUM(det.valdebito) AS debit
                   FROM comprobante_cab cab, comprobante_det det
                  WHERE cab.fecha BETWEEN ? AND ?{$voucherTypeFilter} AND cab.estado = '1'
                    AND det.numerotipo = cab.numerotipo AND det.tipo_comp = cab.tipo_comp
                    AND (det.valdebito = 0 OR det.valdebito = 'N/A') AND (det.valcredito = 0 OR det.valcredito = 'N/A')
                    AND cab.concepto NOT LIKE ?{$receipt916Filter}
                  ORDER BY cab.tipo_comp, cab.numerotipo",
                $parameters,
            );
            /*
             * With no matching line the sum is NULL, which the legacy
             * `== '0'` did not take as zero.
             */
            $rows = array_values(array_filter($rows, fn (array $row): bool => $row['credit'] !== null && (float) $row['credit'] == 0));
        } else {
            $rows = Query::select(
                $this->entity,
                "SELECT cab.tipo_comp, cab.numerotipo, cab.fecha, cab.concepto, cab.total_debito, cab.total_credito
                   FROM comprobante_cab cab
                  WHERE cab.fecha BETWEEN ? AND ?{$voucherTypeFilter} AND cab.estado = '1'
                    AND NOT EXISTS (SELECT * FROM comprobante_det det WHERE cab.numerotipo = det.numerotipo AND cab.tipo_comp = det.tipo_comp)
                    AND cab.concepto NOT LIKE ?{$receipt916Filter}
                  ORDER BY cab.tipo_comp, cab.numerotipo",
                $parameters,
            );
        }

        return array_map(function (array $row): UnpostedVouchersEntry {
            $type = (string) $row['tipo_comp'];
            $voucherType = $this->voucherType($type);

            return new UnpostedVouchersEntry(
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
}
