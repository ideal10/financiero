<?php

declare(strict_types=1);

namespace Modules\Contabilidad\IntegridadComprobantes;

use Modules\Contabilidad\TipoComprobanteCatalog;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;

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
 * quirks are kept (see docs/es/contabilidad/chequeos-comprobantes.md); each has its own
 * test.
 */
final class IntegridadComprobantesCalculator
{
    private readonly TipoComprobanteCatalog $catalog;

    public function __construct(private readonly Connection $db)
    {
        $this->catalog = new TipoComprobanteCatalog($db);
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
        $digits = $this->db->table('nivelesctas')->selectRaw('SUM(digitos) AS digits')->get()->first()?->digits;
        if ($digits === null) {
            return new IntegridadComprobantesResult([]);
        }

        $rows = $this->db->query()
            ->fromRaw('comprobante_cab, comprobante_det')
            ->distinct()
            ->select('comprobante_det.id_comp', 'comprobante_cab.tipo_comp', 'comprobante_cab.numerotipo', 'comprobante_cab.fecha', 'comprobante_det.cuenta')
            ->selectRaw('SUM(comprobante_det.valdebito) AS debit, SUM(comprobante_det.valcredito) AS credit')
            ->whereBetween('comprobante_cab.fecha', [$dateFrom, $dateTo])
            ->whereColumn('comprobante_det.tipo_comp', 'comprobante_cab.tipo_comp')
            ->whereColumn('comprobante_det.numerotipo', 'comprobante_cab.numerotipo')
            ->whereRaw('LENGTH(comprobante_det.cuenta) != ?', [(string) $digits])
            ->where('comprobante_cab.estado', '1')
            ->where('comprobante_det.tipo_comp', '!=', '101')
            ->groupBy('comprobante_det.id_comp', 'comprobante_cab.tipo_comp', 'comprobante_cab.numerotipo')
            ->orderBy('comprobante_cab.tipo_comp')
            ->orderBy('comprobante_cab.numerotipo')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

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
        $rows = $this->db->query()
            ->fromRaw('comprobante_cab AS TB3, comprobante_det AS TB1')
            ->leftJoin('cuentasnicsp as TB2', function (JoinClause $join): void {
                $join->on('TB1.cuenta', '=', 'TB2.cuenta')->where('TB2.tipo', '=', 'Auxiliar');
            })
            ->distinct()
            ->select('TB1.id_comp', 'TB3.tipo_comp', 'TB3.numerotipo', 'TB3.fecha', 'TB1.cuenta')
            ->whereNull('TB2.cuenta')
            ->whereColumn('TB3.tipo_comp', 'TB1.tipo_comp')
            ->whereColumn('TB3.numerotipo', 'TB1.numerotipo')
            ->whereBetween('TB3.fecha', [$dateFrom, $dateTo])
            ->where('TB3.estado', '1')
            ->groupBy('TB1.cuenta', 'TB3.tipo_comp', 'TB3.numerotipo', 'TB3.fecha')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

        return new IntegridadComprobantesResult(array_map(fn (array $row): IntegridadComprobantesEntry => $this->entry($row, account: (string) $row['cuenta']), $rows));
    }

    /**
     * The type and number of more than one active voucher of the period,
     * with the date and concept of the first active voucher of that type
     * and number by date and concept, of any date.
     */
    public function repeatedHeaders(string $dateFrom, string $dateTo): IntegridadComprobantesResult
    {
        $rows = $this->db->table('comprobante_cab as TB1')
            ->select('TB1.tipo_comp', 'TB1.numerotipo')
            ->selectRaw('COUNT(*) AS repeticiones')
            ->whereBetween('TB1.fecha', [$dateFrom, $dateTo])
            ->where('TB1.estado', '1')
            ->groupBy('TB1.tipo_comp', 'TB1.numerotipo')
            ->havingRaw('repeticiones > 1')
            ->orderBy('TB1.tipo_comp')
            ->orderBy('TB1.numerotipo')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

        $entries = [];
        foreach ($rows as $row) {
            $first = (array) $this->db->table('comprobante_cab as CAB')
                ->select('CAB.fecha', 'CAB.concepto')
                ->where('CAB.tipo_comp', (string) $row['tipo_comp'])
                ->where('CAB.numerotipo', (string) $row['numerotipo'])
                ->where('CAB.estado', '1')
                ->orderBy('CAB.fecha')
                ->orderBy('CAB.concepto')
                ->limit(1)
                ->first();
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
        $rows = $this->db->query()
            ->fromRaw('comprobante_cab AS TB3, comprobante_det AS TB1')
            ->distinct()
            ->select('TB1.id_comp', 'TB3.tipo_comp', 'TB3.numerotipo', 'TB3.fecha', 'TB1.cuenta')
            ->whereColumn('TB3.tipo_comp', 'TB1.tipo_comp')
            ->whereColumn('TB3.numerotipo', 'TB1.numerotipo')
            ->where(fn (Builder $query): Builder => $query->where('TB1.valdebito', '<', 0)->orWhere('TB1.valcredito', '<', 0))
            ->whereBetween('TB3.fecha', [$dateFrom, $dateTo])
            ->where('TB3.estado', '1')
            ->groupBy('TB1.cuenta', 'TB3.tipo_comp', 'TB3.numerotipo', 'TB3.fecha')
            ->orderBy('TB3.tipo_comp')
            ->orderBy('TB3.numerotipo')
            ->orderBy('TB3.fecha')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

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
