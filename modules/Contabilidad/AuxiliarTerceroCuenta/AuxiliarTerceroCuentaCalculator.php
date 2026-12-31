<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTerceroCuenta;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\LegacyNames;

/**
 * Builds the Auxiliar por Tercero x Cuenta report the way the legacy screen
 * (`cont-auxiliartercerocuenta.php`) did, so both give the same numbers. Its
 * rules differ from the other ledgers', and are kept as they were:
 *
 * - the period lists every voucher line of the account range whose third
 *   party contains the filter, without type 7. Every other type counts (13,
 *   19 and 100 to 104 included), and so do zero and negative amounts;
 * - the opening balance is that exact third party's: every movement before
 *   the period, from the first voucher on, without types 7 and 19, plus,
 *   only when the period starts on January 1, ends after it and the first
 *   account of the filter has more than 8 digits, that year's type 7
 *   vouchers. Both sums are grouped by account and only the first account
 *   the database returns is taken, so with a range of accounts the opening
 *   balance is one account's;
 * - a single running balance goes through every line, whatever its account;
 * - the queries are the legacy ones, so the lines come in the same order: by
 *   date, voucher type, voucher number and line.
 */
final class AuxiliarTerceroCuentaCalculator
{
    /** A first account longer than this adds the year's opening vouchers when the period starts on January 1. */
    private const int OPENING_VOUCHER_MIN_DIGITS = 9;

    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $voucherTypes = [];

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    public function calculate(AuxiliarTerceroCuentaCriteria $criteria): AuxiliarTerceroCuentaResult
    {
        $openingBalance = $this->openingVouchers($criteria) + $this->priorMovements($criteria);

        $rows = $this->rows(
            $this->vouchers()
                ->distinct()
                ->select('det.id_det', 'cab.numerotipo', 'cab.tipo_comp', 'cab.fecha', 'det.cuenta', 'det.tercero', 'det.centrocosto', 'det.detalle', 'det.valdebito', 'det.valcredito')
                ->where('det.tercero', 'like', '%'.$criteria->thirdParty.'%')
                ->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
                ->whereBetween('det.cuenta', [$criteria->accountFrom, $criteria->accountTo])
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
            $entries[] = new AuxiliarTerceroCuentaEntry(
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

        return new AuxiliarTerceroCuentaResult(
            thirdParty: $criteria->thirdParty,
            thirdPartyName: $this->names->thirdParty($criteria->thirdParty),
            openingBalance: $openingBalance,
            entries: $entries,
            totalDebits: $totalDebits,
            totalCredits: $totalCredits,
            closingBalance: $openingBalance + $totalDebits - $totalCredits,
        );
    }

    public function accountName(string $account): string
    {
        return $this->names->account($account);
    }

    public function thirdPartyName(string $document): string
    {
        return $this->names->thirdParty($document);
    }

    /**
     * Every movement of the exact third party in the account range before
     * the period, without types 7 and 19, grouped by account: only the first
     * account the database returns counts.
     */
    private function priorMovements(AuxiliarTerceroCuentaCriteria $criteria): float
    {
        $rows = $this->rows(
            $this->vouchers()
                ->distinct()
                ->select('det.cuenta')
                ->selectRaw('(SUM(det.valdebito) - SUM(det.valcredito)) AS saldof')
                ->where('det.tercero', $criteria->thirdParty)
                ->whereBetween('det.cuenta', [$criteria->accountFrom, $criteria->accountTo])
                ->whereBetween('cab.fecha', ['', $criteria->dayBefore()])
                ->where('cab.estado', '1')
                ->where('cab.tipo_comp', '<>', '7')
                ->whereRaw('det.tipo_comp <> 19')
                ->where('det.centrocosto', 'like', '%'.$criteria->costCenter.'%')
                ->groupBy('det.cuenta')
                ->orderBy('cab.tipo_comp')
                ->orderBy('cab.numerotipo')
                ->orderBy('det.id_det'),
        );

        return (float) ($rows[0]['saldof'] ?? 0);
    }

    /**
     * The type 7 vouchers of the period's first year, only when the period
     * starts on January 1 and ends after it and the filter's first account
     * has more than 8 digits; grouped by account like priorMovements().
     */
    private function openingVouchers(AuxiliarTerceroCuentaCriteria $criteria): float
    {
        $yearStart = $criteria->yearStart();
        if (! ($criteria->dateFrom <= $yearStart && $criteria->dateTo > $yearStart) || strlen($criteria->accountFrom) < self::OPENING_VOUCHER_MIN_DIGITS) {
            return 0.0;
        }

        $rows = $this->rows(
            $this->vouchers()
                ->distinct()
                ->select('det.cuenta')
                ->selectRaw('(SUM(det.valdebito) - SUM(det.valcredito)) AS saldof')
                ->where('det.tercero', $criteria->thirdParty)
                ->whereBetween('det.cuenta', [$criteria->accountFrom, $criteria->accountTo])
                ->where('cab.estado', '1')
                ->where('cab.tipo_comp', '7')
                ->whereRaw('YEAR(cab.fecha) = ?', [substr($criteria->dateFrom, 0, 4)])
                ->whereRaw('det.tipo_comp <> 19')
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
