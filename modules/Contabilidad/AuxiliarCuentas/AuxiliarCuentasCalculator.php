<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentas;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaEntry;
use Modules\Contabilidad\LegacyNames;

/**
 * Builds the Auxiliar de varias cuentas report the way the legacy screen
 * (`cont-auxiliarcuentas.php`) did, so both give the same numbers. Its rules
 * differ from the account ledger's (`AccountLedgerCalculator`), and are kept
 * as they were:
 *
 * - the accounts are those of 9 or 10 digits between the two codes, compared
 *   as text, with a movement up to the end of the period, taken in the order
 *   of the legacy query (by the voucher type, number and line its database
 *   picks for each account); only those with entries in the period show;
 * - the opening balance is every movement before the period, from the first
 *   voucher on (types 7, 13 and 19 included; 100 to 104 not). The legacy loop
 *   rewrote its filters after the first account, so, unless consolidated,
 *   only the first account adds its opening vouchers (type 102, whatever
 *   their date and cost center), and only the others leave out type 19 and
 *   the other entities' cost centers from the opening balance;
 * - the period leaves out the types 7, 101, 102 and 103, but not 13, 100 or
 *   104, and counts zero and negative amounts;
 * - voucher lines with no document reference (`id_comp`) are left out
 *   whenever no reversed document is (the legacy `NOT IN ('')`);
 * - entries are in date order. The legacy screen sorted by date only, so its
 *   same-day order was the database's; here they follow the voucher type and
 *   number, then the line.
 */
final class AuxiliarCuentasCalculator
{
    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $voucherTypes = [];

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    public function calculate(AuxiliarCuentasCriteria $criteria): AuxiliarCuentasResult
    {
        $reversals = $this->reversedDocuments($criteria);
        $otherEntities = $criteria->consolidated ? [] : $this->otherEntities();

        $query = $this->accountsVouchers($criteria, $reversals)
            ->select('det.cuenta')
            ->selectRaw(
                'SUM(IF(cab.fecha <= ?, det.valdebito, 0)) - SUM(IF(cab.fecha <= ?, det.valcredito, 0)) AS saldof',
                [$criteria->dayBefore(), $criteria->dayBefore()],
            )
            ->whereBetween('cab.fecha', ['', $criteria->dateTo])
            ->tap(fn (Builder $query): Builder => $this->withoutTypes($query, ['102', '100', '101', '103', '104']));
        $this->forTheEntity($query, $criteria->consolidated, $otherEntities)
            ->where('det.centrocosto', 'like', '%'.$criteria->costCenter.'%')
            ->groupBy('det.cuenta')
            ->orderBy('cab.tipo_comp')
            ->orderBy('cab.numerotipo')
            ->orderBy('det.id_det');
        $accounts = $this->rows($query);
        $firstAccount = (string) ($accounts[0]['cuenta'] ?? '');

        $openingVouchers = $accounts === [] ? [] : $this->openingVouchers($criteria, $firstAccount, $reversals, $otherEntities);
        $rowsByAccount = $accounts === [] ? [] : $this->periodRows($criteria, $reversals, $otherEntities);
        $rowsOfAccounts = array_merge(...array_values($rowsByAccount));
        $this->names->preload(array_column($rowsOfAccounts, 'cuenta'), array_column($rowsOfAccounts, 'tercero'));

        $headings = $this->oldChartNames(array_map(strval(...), array_column($accounts, 'cuenta')));

        $ledgers = [];
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        foreach ($accounts as $position => $accountRow) {
            $account = (string) $accountRow['cuenta'];
            $rows = $rowsByAccount[$this->key($account)] ?? [];
            if ($rows === []) {
                continue;
            }

            $priorMovements = $position === 0 && ! $criteria->consolidated
                ? $this->firstAccountPriorMovements($criteria, $account, $reversals)
                : (float) $accountRow['saldof'];
            $balance = round(($openingVouchers[$this->key($account)] ?? 0.0) + $priorMovements, 2);
            $entries = [];
            foreach ($rows as $row) {
                $debit = (float) ($row['valdebito'] ?? 0);
                $credit = (float) ($row['valcredito'] ?? 0);
                $balanceAfter = $balance + $debit - $credit;
                $thirdParty = (string) ($row['tercero'] ?? '');
                $voucherType = $this->voucherType((string) $row['tipo_comp']);
                $entries[] = new AuxiliarCuentaEntry(
                    date: (string) $row['fecha'],
                    voucherType: (int) $row['tipo_comp'],
                    voucherTypeName: $voucherType['name'],
                    voucherNumber: (string) $row['numerotipo'],
                    account: (string) $row['cuenta'],
                    accountName: $this->names->account((string) $row['cuenta']),
                    costCenter: (string) ($row['centrocosto'] ?? ''),
                    thirdParty: $thirdParty,
                    thirdPartyName: $this->names->thirdParty($thirdParty),
                    detail: (string) ($row['detalle'] ?? ''),
                    balanceBefore: $balance,
                    debit: $debit,
                    credit: $credit,
                    balanceAfter: $balanceAfter,
                    voucherTypeCode: $voucherType['code'],
                    voucherCategory: $voucherType['category'],
                );
                $totalDebits += $debit;
                $totalCredits += $credit;
                $balance = $balanceAfter;
            }
            $ledgers[] = new CuentaAuxiliarCuentas($account, $headings[$this->key($account)] ?? '', $entries);
        }

        return new AuxiliarCuentasResult($ledgers, $totalDebits, $totalCredits);
    }

    /**
     * The account's name as the legacy `buscacuenta()` gave it (LegacyNames),
     * for the account fields of the screen.
     */
    public function accountName(string $account): string
    {
        return $this->names->account($account);
    }

    /**
     * The opening vouchers (type 102, whatever their date and cost center) by
     * account, as key() gives it: every account's when consolidated, only the
     * first one's otherwise. After the first account the legacy loop had
     * rewritten its type 19 and other entities filters for the `det` alias,
     * so this query, which had no such alias, failed and added nothing.
     *
     * @param  non-empty-list<string>  $reversals
     * @param  list<string>  $otherEntities
     * @return array<array-key, float>
     */
    private function openingVouchers(AuxiliarCuentasCriteria $criteria, string $firstAccount, array $reversals, array $otherEntities): array
    {
        $query = $this->accountsVouchers($criteria, $reversals)
            ->select('det.cuenta')
            ->selectRaw('(SUM(det.valdebito) - SUM(det.valcredito)) AS saldof')
            ->where('cab.tipo_comp', '102')
            ->groupBy('det.cuenta');
        if (! $criteria->consolidated) {
            $query->where('det.cuenta', $firstAccount);
        }

        $balances = [];
        foreach ($this->rows($this->forTheEntity($query, $criteria->consolidated, $otherEntities)) as $row) {
            $balances[$this->key((string) $row['cuenta'])] = (float) $row['saldof'];
        }

        return $balances;
    }

    /**
     * The first account's movements before the period, unless consolidated:
     * the legacy query had no type 19 nor other entities filters yet, which
     * the ones of the accounts after it got (see openingVouchers()).
     *
     * @param  non-empty-list<string>  $reversals
     */
    private function firstAccountPriorMovements(AuxiliarCuentasCriteria $criteria, string $account, array $reversals): float
    {
        $rows = $this->rows(
            $this->accountsVouchers($criteria, $reversals)
                ->selectRaw('(SUM(det.valdebito) - SUM(det.valcredito)) AS saldof')
                ->where('det.cuenta', $account)
                ->whereBetween('cab.fecha', ['', $criteria->dayBefore()])
                ->tap(fn (Builder $query): Builder => $this->withoutTypes($query, ['102', '100', '101', '103', '104']))
                ->where('det.centrocosto', 'like', '%'.$criteria->costCenter.'%'),
        );

        return (float) ($rows[0]['saldof'] ?? 0);
    }

    /**
     * The voucher lines of the period by account, as key() gives it, or one
     * row per voucher when summarized, in date order. A voucher shows the
     * third party, cost center and detail of its first line of the account;
     * the legacy query left the database to pick the line.
     *
     * @param  non-empty-list<string>  $reversals
     * @param  list<string>  $otherEntities
     * @return array<array-key, non-empty-array<array-key, array<string, mixed>>>
     */
    private function periodRows(AuxiliarCuentasCriteria $criteria, array $reversals, array $otherEntities): array
    {
        $query = $this->accountsVouchers($criteria, $reversals)
            ->select('cab.numerotipo', 'cab.tipo_comp', 'cab.fecha', 'cab.concepto', 'det.cuenta', 'det.tercero', 'det.centrocosto', 'det.detalle')
            ->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
            ->tap(fn (Builder $query): Builder => $this->withoutTypes($query, ['7', '102', '103', '101']));
        $this->forTheEntity($query, $criteria->consolidated, $otherEntities)
            ->where('det.centrocosto', 'like', '%'.$criteria->costCenter.'%');
        $query->addSelect('det.valdebito', 'det.valcredito')->orderBy('cab.fecha')->orderBy('cab.tipo_comp')->orderBy('cab.numerotipo')->orderBy('det.id_det');

        $rows = [];
        foreach ($this->rows($query) as $row) {
            $account = $this->key((string) $row['cuenta']);
            $voucher = "{$row['tipo_comp']} {$row['numerotipo']}";
            if (! $criteria->summarized) {
                $rows[$account][] = $row;
            } elseif (isset($rows[$account][$voucher])) {
                $rows[$account][$voucher]['valdebito'] += (float) $row['valdebito'];
                $rows[$account][$voucher]['valcredito'] += (float) $row['valcredito'];
            } else {
                $rows[$account][$voucher] = $row;
            }
        }

        return $rows;
    }

    /**
     * The approved vouchers' lines of the accounts of the report, but those
     * of the reversed documents.
     *
     * @param  non-empty-list<string>  $reversals
     */
    private function accountsVouchers(AuxiliarCuentasCriteria $criteria, array $reversals): Builder
    {
        return $this->vouchers()
            ->whereBetween('det.cuenta', [$criteria->accountFrom, $criteria->accountTo])
            ->where(fn (Builder $length): Builder => $length->whereRaw('LENGTH(det.cuenta) = 9')->orWhereRaw('LENGTH(det.cuenta) = 10'))
            ->where('cab.estado', '1')
            ->whereNotIn('det.id_comp', $reversals)
            ->where('det.cuenta', '!=', '');
    }

    /**
     * An account as the database compares it: some are stored with a
     * trailing blank, which it ignores.
     */
    private function key(string $account): string
    {
        return rtrim($account);
    }

    /**
     * The names of the accounts' heading rows by account, as key() gives it,
     * as the legacy `buscacuentacont()` gave them: from the old chart
     * (`cuentas`) only, of any type, so an account only in the NICSP chart
     * has none.
     *
     * @param  list<string>  $accounts
     * @return array<array-key, string>
     */
    private function oldChartNames(array $accounts): array
    {
        $names = [];
        foreach ($this->rows($this->db->table('cuentas')->select('cuenta', 'nombre')->whereIn('cuenta', $accounts)) as $row) {
            $names[$this->key((string) $row['cuenta'])] = (string) $row['nombre'];
        }

        return $names;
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
     * Unless consolidated, leaves out type 19; leaves out the given cost
     * centers (the other entities').
     *
     * @param  list<string>  $otherEntities
     */
    private function forTheEntity(Builder $query, bool $consolidated, array $otherEntities): Builder
    {
        if (! $consolidated) {
            $query->whereRaw('det.tipo_comp <> 19');
        }
        foreach ($otherEntities as $costCenter) {
            $query->where('det.centrocosto', '<>', $costCenter);
        }

        return $query;
    }

    /**
     * The cost centers of the other entities (`entidad = 'N'`).
     *
     * @return list<string>
     */
    private function otherEntities(): array
    {
        return $this->db->table('centrocosto')
            ->where('entidad', 'N')
            ->pluck('id_cc')
            ->map(fn (mixed $code): string => (string) $code)
            ->all();
    }

    /**
     * Leaves out the vouchers of the given types, one comparison each as the
     * legacy query had them.
     *
     * @param  list<string>  $types
     */
    private function withoutTypes(Builder $query, array $types): Builder
    {
        foreach ($types as $type) {
            $query->where('cab.tipo_comp', '<>', $type);
        }

        return $query;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }

    /**
     * The document references (`id_comp`) to leave out: with Sin reversión,
     * every reversal dated in the period and the document it reverses. When
     * there are none the list holds a blank, as the legacy `NOT IN ('')`
     * did, which leaves out the lines with no reference.
     *
     * @return non-empty-list<string>
     */
    private function reversedDocuments(AuxiliarCuentasCriteria $criteria): array
    {
        $documents = [];
        if ($criteria->withoutReversals) {
            $reversed = $this->db->table('comprobante_cab')
                ->select('tipo_comp', 'numerotipo')
                ->where('tipo_comp', '>', 2000)
                ->whereBetween('fecha', [$criteria->dateFrom, $criteria->dateTo])
                ->where('estado', '1')
                ->orderBy('tipo_comp')
                ->orderBy('numerotipo')
                ->get();
            foreach ($reversed as $row) {
                $documents[] = "{$row->tipo_comp} {$row->numerotipo}";
                $documents[] = ((int) $row->tipo_comp - 2000).' '.$row->numerotipo;
            }
        }

        return $documents === [] ? [''] : $documents;
    }
}
