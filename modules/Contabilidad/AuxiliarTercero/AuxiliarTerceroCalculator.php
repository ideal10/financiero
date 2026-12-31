<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTercero;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\LegacyNames;

/**
 * Builds the Auxiliar por Tercero report the way the legacy screen
 * (`cont-auxiliartercero.php`) did, so both give the same numbers. Its rules
 * differ from the other ledgers', and are kept as they were:
 *
 * - the period lists every voucher line of the exact third party, in every
 *   account, without type 7. Every other type counts (13, 19 and 100 to 104
 *   included), and so do zero and negative amounts;
 * - the opening balance is the sum of two parts, each grouped by account
 *   with only the first account the database returns taken: the movements
 *   from January 1 of the user's fiscal year (not the period's) to the day
 *   before the period, without type 7; and every type 102 voucher of the
 *   third party, of any date;
 * - a single running balance goes through every line, whatever its account;
 * - the queries are the legacy ones, so the lines come in the same order: by
 *   date, voucher type, voucher number and line.
 */
final class AuxiliarTerceroCalculator
{
    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $voucherTypes = [];

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    public function calculate(AuxiliarTerceroCriteria $criteria): AuxiliarTerceroResult
    {
        $openingBalance = $this->openingVouchers($criteria) + $this->priorMovements($criteria);

        $rows = $this->rows(
            $this->vouchers()
                ->distinct()
                ->select('det.id_det', 'cab.numerotipo', 'cab.tipo_comp', 'cab.fecha', 'det.cuenta', 'det.tercero', 'det.centrocosto', 'det.detalle', 'det.valdebito', 'det.valcredito')
                ->where('det.tercero', $criteria->thirdParty)
                ->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
                ->where('cab.estado', '1')
                ->where('cab.tipo_comp', '<>', '7')
                ->where('det.centrocosto', 'like', '%'.$criteria->costCenter.'%')
                ->groupBy('det.id_det')
                ->orderBy('cab.fecha')
                ->orderBy('cab.tipo_comp')
                ->orderBy('cab.numerotipo')
                ->orderBy('det.id_det'),
        );

        $this->names->preload(array_column($rows, 'cuenta'), array_column($rows, 'tercero'));

        $entries = [];
        $balance = $openingBalance;
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        foreach ($rows as $row) {
            $debit = (float) $row['valdebito'];
            $credit = (float) $row['valcredito'];
            $balanceAfter = $balance + $debit - $credit;
            $account = (string) $row['cuenta'];
            $thirdParty = (string) $row['tercero'];
            $voucherType = $this->voucherType((string) $row['tipo_comp']);
            $entries[] = new AuxiliarTerceroEntry(
                date: (string) $row['fecha'],
                voucherType: $voucherType['code'],
                voucherTypeName: $voucherType['name'],
                voucherCategory: $voucherType['category'],
                voucherNumber: (string) $row['numerotipo'],
                costCenter: (string) $row['centrocosto'],
                account: $account,
                accountName: $this->names->account($account),
                thirdParty: $thirdParty,
                thirdPartyName: $this->names->thirdParty($thirdParty),
                detail: (string) $row['detalle'],
                balanceBefore: $balance,
                debit: $debit,
                credit: $credit,
                balanceAfter: $balanceAfter,
            );
            $totalDebits += $debit;
            $totalCredits += $credit;
            $balance = $balanceAfter;
        }

        return new AuxiliarTerceroResult(
            thirdParty: $criteria->thirdParty,
            thirdPartyName: $this->names->thirdParty($criteria->thirdParty),
            openingBalance: $openingBalance,
            entries: $entries,
            totalDebits: $totalDebits,
            totalCredits: $totalCredits,
            closingBalance: $openingBalance + $totalDebits - $totalCredits,
        );
    }

    public function thirdPartyName(string $document): string
    {
        return $this->names->thirdParty($document);
    }

    /**
     * The third party's movements from January 1 of the user's fiscal year
     * to the day before the period, without type 7, grouped by account: only
     * the first account the database returns counts.
     */
    private function priorMovements(AuxiliarTerceroCriteria $criteria): float
    {
        $rows = $this->rows(
            $this->vouchers()
                ->distinct()
                ->select('det.cuenta')
                ->selectRaw('(SUM(det.valdebito) - SUM(det.valcredito)) AS saldof')
                ->where('det.tercero', $criteria->thirdParty)
                ->whereBetween('cab.fecha', [$criteria->fiscalYearStart(), $criteria->dayBefore()])
                ->where('cab.estado', '1')
                ->where('cab.tipo_comp', '<>', '7')
                ->where('det.centrocosto', 'like', '%'.$criteria->costCenter.'%')
                ->groupBy('det.cuenta')
                ->orderBy('cab.tipo_comp')
                ->orderBy('cab.numerotipo')
                ->orderBy('det.id_det'),
        );

        return (float) ($rows[0]['saldof'] ?? 0);
    }

    /**
     * Every type 102 voucher of the third party, of any date, grouped by
     * account like priorMovements(): only the first account counts.
     */
    private function openingVouchers(AuxiliarTerceroCriteria $criteria): float
    {
        $rows = $this->rows(
            $this->vouchers()
                ->distinct()
                ->select('det.cuenta')
                ->selectRaw('(SUM(det.valdebito) - SUM(det.valcredito)) AS saldof')
                ->where('det.tercero', $criteria->thirdParty)
                ->where('cab.estado', '1')
                ->where('cab.tipo_comp', '102')
                ->where('det.centrocosto', 'like', '%'.$criteria->costCenter.'%')
                ->groupBy('det.cuenta')
                ->orderBy('cab.tipo_comp')
                ->orderBy('cab.numerotipo')
                ->orderBy('det.id_det'),
        );

        return (float) ($rows[0]['saldof'] ?? 0);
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

    /**
     * The vouchers (`cab`) joined to their lines (`det`) by type and number,
     * as the legacy comma join did.
     */
    private function vouchers(): Builder
    {
        return $this->db->table('comprobante_cab as cab')
            ->join('comprobante_det as det', fn (JoinClause $join) => $join->on('det.tipo_comp', '=', 'cab.tipo_comp')->on('det.numerotipo', '=', 'cab.numerotipo'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }
}
