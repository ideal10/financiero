<?php

declare(strict_types=1);

namespace Modules\Contabilidad\MovimientosPeriodo;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\LegacyNames;

/**
 * Builds the Movimientos por Periodo report the way the legacy screen
 * (`cont-auxiliarmovimientos.php`) did, so both give the same lines. Its
 * rules are kept as they were:
 *
 * - every voucher line of the period, of every account, third party and cost
 *   center, from the active vouchers (`estado = '1'`); with no voucher type
 *   chosen every type counts, 7 and 102 included;
 * - the header joins the lines by type and number only, so a voucher whose
 *   header is stored twice lists each of its lines twice, and the voucher
 *   row repeats every time the header changes between lines;
 * - the queries are the legacy ones, so the lines come in the same order: by
 *   date, voucher type, voucher number and line.
 */
final class MovimientosPeriodoCalculator
{
    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $voucherTypes = [];

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    public function calculate(MovimientosPeriodoCriteria $criteria): MovimientosPeriodoResult
    {
        $rows = $this->voucherLines($criteria);
        $storedAmounts = $this->storedAmounts(array_column($rows, 'comprobante_det.id_det'));

        $entries = [];
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        $previousVoucher = null;
        foreach ($rows as $row) {
            $lineId = (string) $row['comprobante_det.id_det'];
            $debit = (float) $row['comprobante_det.valdebito'];
            $credit = (float) $row['comprobante_det.valcredito'];
            $account = (string) $row['comprobante_det.cuenta'];
            $thirdParty = (string) $row['comprobante_det.tercero'];
            $voucherType = $this->voucherType((string) $row['comprobante_cab.tipo_comp']);
            $voucher = (string) $row['comprobante_cab.id_comp'];
            $entries[] = new MovimientosPeriodoEntry(
                startsVoucher: $voucher !== $previousVoucher,
                date: (string) $row['comprobante_cab.fecha'],
                voucherType: $voucherType['code'],
                voucherTypeName: $voucherType['name'],
                voucherCategory: $voucherType['category'],
                voucherNumber: (string) $row['comprobante_cab.numerotipo'],
                account: $account,
                accountName: $this->names->account($account),
                costCenter: (string) $row['comprobante_det.centrocosto'],
                thirdParty: $thirdParty,
                thirdPartyName: $this->names->thirdParty($thirdParty),
                detail: (string) $row['comprobante_det.detalle'],
                debit: $debit,
                credit: $credit,
                storedDebit: $storedAmounts[$lineId]['debit'] ?? '',
                storedCredit: $storedAmounts[$lineId]['credit'] ?? '',
            );
            $previousVoucher = $voucher;
            $totalDebits += $debit;
            $totalCredits += $credit;
        }

        return new MovimientosPeriodoResult($entries, $totalDebits, $totalCredits);
    }

    /**
     * Runs the legacy `SELECT DISTINCT *` as it was: any other column list
     * lets the database order the lines of a voucher stored twice another
     * way. So it reads every column of both tables, in their order, and each
     * is keyed by table and name, since both tables share some names.
     *
     * @return list<array<string, mixed>>
     */
    private function voucherLines(MovimientosPeriodoCriteria $criteria): array
    {
        $schema = $this->db->getSchemaBuilder();
        $columns = [];
        foreach (['comprobante_cab', 'comprobante_det'] as $table) {
            foreach ($schema->getColumnListing($table) as $column) {
                $columns[] = "{$table}.{$column} as {$table}.{$column}";
            }
        }

        return $this->db->table('comprobante_cab')
            ->distinct()
            ->select($columns)
            ->join('comprobante_det', fn (JoinClause $join) => $join->on('comprobante_det.tipo_comp', '=', 'comprobante_cab.tipo_comp')->on('comprobante_det.numerotipo', '=', 'comprobante_cab.numerotipo'))
            ->whereBetween('comprobante_cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
            ->where('comprobante_cab.estado', '1')
            ->when($criteria->voucherType !== '', fn (Builder $query): Builder => $query->where('comprobante_cab.tipo_comp', $criteria->voucherType))
            ->orderBy('comprobante_cab.fecha')
            ->orderBy('comprobante_cab.tipo_comp')
            ->orderBy('comprobante_cab.numerotipo')
            ->orderBy('comprobante_det.id_det')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();
    }

    /**
     * The debit and credit of each line as the database writes them, which
     * is what the legacy CSV held (e.g. 0.0000000074505805969238, where PHP
     * writes 7.4505805969238E-9).
     *
     * @param  list<int|string>  $lineIds
     * @return array<string, array{debit: string, credit: string}>
     */
    private function storedAmounts(array $lineIds): array
    {
        $amounts = [];
        foreach (array_chunk(array_values(array_unique($lineIds)), 1000) as $chunk) {
            $rows = $this->db->table('comprobante_det')
                ->selectRaw('id_det, CAST(valdebito AS CHAR) AS debit, CAST(valcredito AS CHAR) AS credit')
                ->whereIn('id_det', $chunk)
                ->get()
                ->map(fn (object $row): array => (array) $row);
            foreach ($rows as $row) {
                $amounts[(string) $row['id_det']] = ['debit' => (string) $row['debit'], 'credit' => (string) $row['credit']];
            }
        }

        return $amounts;
    }

    /**
     * The active voucher types for the screen's filter, by name, as the
     * legacy select listed them.
     *
     * @return list<array{code: string, name: string}>
     */
    public function voucherTypes(): array
    {
        return $this->db->table('tipo_comprobante')
            ->select('codigo', 'nombre')
            ->where('estado', 'S')
            ->orderBy('nombre')
            ->get()
            ->map(fn (object $row): array => ['code' => (string) $row->codigo, 'name' => (string) $row->nombre])
            ->all();
    }

    /**
     * The voucher type's name, code and category (what the voucher screen
     * opens it by), compared as a number as the legacy `codigo=$tipo` did.
     * A type with no row keeps the voucher's own code.
     *
     * @return array{name: string, code: string, category: string}
     */
    private function voucherType(string $type): array
    {
        if (! isset($this->voucherTypes[$type])) {
            $row = (array) $this->db->table('tipo_comprobante')
                ->select('nombre', 'codigo', 'id_cat')
                ->whereRaw('codigo = ? + 0', [$type])
                ->get()
                ->first();
            $this->voucherTypes[$type] = [
                'name' => (string) ($row['nombre'] ?? ''),
                'code' => (string) ($row['codigo'] ?? $type),
                'category' => (string) ($row['id_cat'] ?? ''),
            ];
        }

        return $this->voucherTypes[$type];
    }
}
