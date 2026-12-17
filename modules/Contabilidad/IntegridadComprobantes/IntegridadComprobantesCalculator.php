<?php

declare(strict_types=1);

namespace Modules\Contabilidad\IntegridadComprobantes;

use Modules\Contabilidad\TipoComprobanteCatalog;
use App\Query;
use mysqli;

/**
 * Builds the four integrity checks of Estado comprobantes > Estructura with
 * the queries of their legacy screens, over the active vouchers
 * (`estado = '1'`) dated in the period:
 *
 * - nonAuxiliaryAccounts() (`cont-cuentasdiferentesvig.php`): the lines
 *   whose account is not as long as all the account levels together;
 * - unknownAccounts() (`cont-cuentasnoexistentes.php`): the lines whose
 *   account is not an auxiliary account of the NICSP chart;
 * - repeatedHeaders() (`cont-cabecerarepetida.php`): the type and number
 *   that more than one active voucher of the period has;
 * - negativeLines() (`cont-comprobantesnegativos.php`): the lines with a
 *   negative debit or credit.
 *
 * The queries keep the legacy columns, grouping and order, so the database
 * picks the same rows and returns them in the same order. The voucher type
 * is the first type whose code is the voucher's type as a number. The
 * quirks are kept (see docs/es/chequeos-comprobantes.md); each has its own
 * test.
 */
final class IntegridadComprobantesCalculator
{
    private readonly TipoComprobanteCatalog $catalog;

    public function __construct(private readonly mysqli $entity)
    {
        $this->catalog = new TipoComprobanteCatalog($entity);
    }

    /**
     * One row per voucher (and line `id_comp`) with lines whose account
     * length differs from the sum of the digits of every account level, of
     * any status; type 101 is left out. The account shown is one of those
     * lines', and the debit and credit add them up. With no account levels
     * the legacy query failed and listed nothing.
     */
    public function nonAuxiliaryAccounts(string $dateFrom, string $dateTo): IntegridadComprobantesResult
    {
        $digits = Query::select($this->entity, 'SELECT SUM(digitos) AS digits FROM nivelesctas')[0]['digits'] ?? null;
        if ($digits === null) {
            return new IntegridadComprobantesResult([]);
        }

        $rows = Query::select(
            $this->entity,
            "SELECT DISTINCT comprobante_det.id_comp, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_det.cuenta,
                    SUM(comprobante_det.valdebito) AS debit, SUM(comprobante_det.valcredito) AS credit
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND LENGTH(comprobante_det.cuenta) != ? AND comprobante_cab.estado = '1' AND comprobante_det.tipo_comp != '101'
              GROUP BY comprobante_det.id_comp, comprobante_cab.tipo_comp, comprobante_cab.numerotipo
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo",
            [$dateFrom, $dateTo, (string) $digits],
        );

        $entries = [];
        $debit = 0.0;
        $credit = 0.0;
        foreach ($rows as $row) {
            $entries[] = $this->entry($row, account: (string) $row['cuenta'], debit: (float) $row['debit'], credit: (float) $row['credit']);
            $debit += (float) $row['debit'];
            $credit += (float) $row['credit'];
        }

        return new IntegridadComprobantesResult($entries, $debit, $credit);
    }

    /**
     * One row per account and voucher with lines whose account is not an
     * auxiliary account (`tipo = 'Auxiliar'`) of `cuentasnicsp`, whatever its
     * status there: parent and blank accounts included. No order was asked,
     * so the rows come as the grouping leaves them.
     */
    public function unknownAccounts(string $dateFrom, string $dateTo): IntegridadComprobantesResult
    {
        $rows = Query::select(
            $this->entity,
            "SELECT DISTINCT TB1.id_comp, TB3.tipo_comp, TB3.numerotipo, TB3.fecha, TB1.cuenta
               FROM comprobante_cab AS TB3, comprobante_det AS TB1
               LEFT JOIN cuentasnicsp AS TB2 ON TB1.cuenta = TB2.cuenta AND TB2.tipo = 'Auxiliar'
              WHERE TB2.cuenta IS NULL AND TB3.tipo_comp = TB1.tipo_comp AND TB3.numerotipo = TB1.numerotipo
                AND TB3.fecha BETWEEN ? AND ? AND TB3.estado = '1'
              GROUP BY TB1.cuenta, TB3.tipo_comp, TB3.numerotipo, TB3.fecha",
            [$dateFrom, $dateTo],
        );

        return new IntegridadComprobantesResult(array_map(fn (array $row): IntegridadComprobantesEntry => $this->entry($row, account: (string) $row['cuenta']), $rows));
    }

    /**
     * The type and number of more than one active voucher of the period,
     * with the date and concept of the first active voucher of that type
     * and number by date and concept, of any date.
     */
    public function repeatedHeaders(string $dateFrom, string $dateTo): IntegridadComprobantesResult
    {
        $rows = Query::select(
            $this->entity,
            "SELECT TB1.tipo_comp, TB1.numerotipo, COUNT(*) AS repeticiones
               FROM comprobante_cab AS TB1
              WHERE TB1.fecha BETWEEN ? AND ? AND TB1.estado = '1'
              GROUP BY TB1.tipo_comp, TB1.numerotipo HAVING repeticiones > 1
              ORDER BY TB1.tipo_comp, TB1.numerotipo",
            [$dateFrom, $dateTo],
        );

        $entries = [];
        foreach ($rows as $row) {
            $first = Query::select(
                $this->entity,
                "SELECT CAB.fecha, CAB.concepto FROM comprobante_cab AS CAB
                  WHERE CAB.tipo_comp = ? AND CAB.numerotipo = ? AND CAB.estado = '1'
                  ORDER BY CAB.fecha, CAB.concepto LIMIT 1",
                [(string) $row['tipo_comp'], (string) $row['numerotipo']],
            )[0];
            $entries[] = $this->entry(['fecha' => $first['fecha'], 'tipo_comp' => $row['tipo_comp'], 'numerotipo' => $row['numerotipo']], concept: (string) $first['concepto'], reflects: false);
        }

        return new IntegridadComprobantesResult($entries);
    }

    /**
     * One row per account and voucher with lines of negative debit or
     * credit, of any status.
     */
    public function negativeLines(string $dateFrom, string $dateTo): IntegridadComprobantesResult
    {
        $rows = Query::select(
            $this->entity,
            "SELECT DISTINCT TB1.id_comp, TB3.tipo_comp, TB3.numerotipo, TB3.fecha, TB1.cuenta
               FROM comprobante_cab AS TB3, comprobante_det AS TB1
              WHERE TB3.tipo_comp = TB1.tipo_comp AND TB3.numerotipo = TB1.numerotipo
                AND (TB1.valdebito < 0 OR TB1.valcredito < 0)
                AND TB3.fecha BETWEEN ? AND ? AND TB3.estado = '1'
              GROUP BY TB1.cuenta, TB3.tipo_comp, TB3.numerotipo, TB3.fecha
              ORDER BY TB3.tipo_comp, TB3.numerotipo, TB3.fecha",
            [$dateFrom, $dateTo],
        );

        return new IntegridadComprobantesResult(array_map(fn (array $row): IntegridadComprobantesEntry => $this->entry($row, account: (string) $row['cuenta']), $rows));
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function entry(array $row, string $account = '', string $concept = '', float $debit = 0.0, float $credit = 0.0, bool $reflects = true): IntegridadComprobantesEntry
    {
        $type = (string) $row['tipo_comp'];
        $voucherType = $this->catalog->byNumericCode($type);

        return new IntegridadComprobantesEntry(
            voucherTypeName: $voucherType['name'],
            voucherTypeCode: $voucherType['code'],
            voucherCategory: $voucherType['category'],
            voucherNumber: (string) $row['numerotipo'],
            date: (string) $row['fecha'],
            account: $account,
            concept: $concept,
            debit: $debit,
            credit: $credit,
            reflectPage: $reflects ? (TipoComprobanteCatalog::REFLECT_PAGES[$type] ?? '') : '',
        );
    }
}
