<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentas;

use Modules\Contabilidad\AuxiliarCuenta\AccountLedgerEntry;
use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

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
final class AccountRangeLedgerCalculator
{
    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $voucherTypes = [];

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $entity)
    {
        $this->names = new LegacyNames($entity);
    }

    public function calculate(AccountRangeLedgerCriteria $criteria): AccountRangeLedgerResult
    {
        $costCenter = '%'.$criteria->costCenter.'%';
        $reversals = $this->reversedDocuments($criteria);
        $placeholders = implode(', ', array_fill(0, count($reversals), '?'));
        [$otherEntitiesFilter, $otherEntities] = $criteria->consolidated ? ['', []] : $this->otherEntitiesFilter('comprobante_det');
        $consolidatedFilter = $criteria->consolidated ? '' : 'AND comprobante_det.tipo_comp <> 19';

        $accounts = array_map(
            fn (array $row): string => (string) $row['cuenta'],
            Query::select(
                $this->entity,
                "SELECT comprobante_det.cuenta, SUM(comprobante_det.valdebito), SUM(comprobante_det.valcredito)
                   FROM comprobante_cab, comprobante_det
                  WHERE comprobante_det.cuenta BETWEEN ? AND ? AND (LENGTH(comprobante_det.cuenta) = 9 OR LENGTH(comprobante_det.cuenta) = 10)
                    AND comprobante_cab.fecha BETWEEN '' AND ?
                    AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                    AND comprobante_cab.tipo_comp <> '102' AND comprobante_cab.tipo_comp <> '100' AND comprobante_cab.tipo_comp <> '101'
                    AND comprobante_cab.tipo_comp <> '103' AND comprobante_cab.tipo_comp <> '104'
                    AND comprobante_cab.estado = '1' AND comprobante_det.id_comp NOT IN ({$placeholders})
                    {$consolidatedFilter} {$otherEntitiesFilter}
                    AND comprobante_det.centrocosto LIKE ? AND comprobante_det.cuenta != ''
                  GROUP BY comprobante_det.cuenta
                  ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
                [$criteria->accountFrom, $criteria->accountTo, $criteria->dateTo, ...$reversals, ...$otherEntities, $costCenter],
            ),
        );

        $ledgers = [];
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        foreach ($accounts as $position => $account) {
            $rows = $this->periodRows($criteria, $account, $reversals);
            if ($rows === []) {
                continue;
            }

            $balance = $this->openingBalance($criteria, $account, $reversals, isFirstAccount: $position === 0);
            $entries = [];
            foreach ($rows as $row) {
                $debit = (float) ($row['valdebito'] ?? 0);
                $credit = (float) ($row['valcredito'] ?? 0);
                $balanceAfter = $balance + $debit - $credit;
                $thirdParty = (string) ($row['tercero'] ?? '');
                $voucherType = $this->voucherType((string) $row['tipo_comp']);
                $entries[] = new AccountLedgerEntry(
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
            $ledgers[] = new AccountRangeLedgerAccount($account, $this->oldChartName($account), $entries);
        }

        return new AccountRangeLedgerResult($ledgers, $totalDebits, $totalCredits);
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
     * The opening balance of one account, rounded to cents as the legacy
     * screen did. After the first account the legacy loop had rewritten its
     * type 19 and other entities filters for the `det` alias: the opening
     * vouchers query, which has no such alias, then failed and added nothing,
     * and the earlier movements, which had no such filters at first, got them.
     *
     * @param  non-empty-list<string>  $reversals
     */
    private function openingBalance(AccountRangeLedgerCriteria $criteria, string $account, array $reversals, bool $isFirstAccount): float
    {
        $placeholders = implode(', ', array_fill(0, count($reversals), '?'));

        $openingVouchers = 0.0;
        if ($criteria->consolidated || $isFirstAccount) {
            [$otherEntitiesFilter, $otherEntities] = $criteria->consolidated ? ['', []] : $this->otherEntitiesFilter('comprobante_det');
            $consolidatedFilter = $criteria->consolidated ? '' : 'AND comprobante_det.tipo_comp <> 19';
            $rows = Query::select(
                $this->entity,
                "SELECT comprobante_det.cuenta, (SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito)) AS saldof
                   FROM comprobante_cab, comprobante_det
                  WHERE comprobante_det.cuenta = ?
                    AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                    AND comprobante_cab.estado = '1' AND comprobante_cab.tipo_comp = '102'
                    AND comprobante_det.id_comp NOT IN ({$placeholders})
                    {$consolidatedFilter} {$otherEntitiesFilter}
                    AND comprobante_det.cuenta != ''
                  GROUP BY comprobante_det.cuenta",
                [$account, ...$reversals, ...$otherEntities],
            );
            $openingVouchers = (float) ($rows[0]['saldof'] ?? 0);
        }

        $filtered = ! $criteria->consolidated && ! $isFirstAccount;
        [$otherEntitiesFilter, $otherEntities] = $filtered ? $this->otherEntitiesFilter('comprobante_det') : ['', []];
        $consolidatedFilter = $filtered ? 'AND comprobante_det.tipo_comp <> 19' : '';
        $rows = Query::select(
            $this->entity,
            "SELECT (SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito)) AS saldof
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.cuenta = ?
                AND comprobante_cab.fecha BETWEEN '' AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.tipo_comp <> '102' AND comprobante_cab.tipo_comp <> '100' AND comprobante_cab.tipo_comp <> '101'
                AND comprobante_cab.tipo_comp <> '103' AND comprobante_cab.tipo_comp <> '104'
                AND comprobante_cab.estado = '1' AND comprobante_det.id_comp NOT IN ({$placeholders})
                {$consolidatedFilter} {$otherEntitiesFilter}
                AND comprobante_det.centrocosto LIKE ? AND comprobante_det.cuenta != ''",
            [$account, $criteria->dayBefore(), ...$reversals, ...$otherEntities, '%'.$criteria->costCenter.'%'],
        );
        $priorMovements = (float) ($rows[0]['saldof'] ?? 0);

        return round($openingVouchers + $priorMovements, 2);
    }

    /**
     * The account's voucher lines of the period, or one row per voucher when
     * summarized, in date order.
     *
     * @param  non-empty-list<string>  $reversals
     * @return list<array<string, mixed>>
     */
    private function periodRows(AccountRangeLedgerCriteria $criteria, string $account, array $reversals): array
    {
        [$otherEntitiesFilter, $otherEntities] = $criteria->consolidated ? ['', []] : $this->otherEntitiesFilter('det');
        $consolidatedFilter = $criteria->consolidated ? '' : 'AND det.tipo_comp <> 19';
        $placeholders = implode(', ', array_fill(0, count($reversals), '?'));
        [$amounts, $grouping, $order] = $criteria->summarized
            ? ['SUM(det.valdebito) AS valdebito, SUM(det.valcredito) AS valcredito', 'GROUP BY cab.numerotipo, cab.tipo_comp', '']
            : ['det.valdebito, det.valcredito', '', ', det.id_det ASC'];

        return Query::select(
            $this->entity,
            "SELECT cab.numerotipo, cab.tipo_comp, cab.fecha, cab.concepto, det.cuenta, det.tercero, det.centrocosto, det.detalle, {$amounts}
               FROM comprobante_cab cab, comprobante_det det
              WHERE det.cuenta = ? AND cab.fecha BETWEEN ? AND ?
                AND det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
                AND cab.estado = '1' AND cab.tipo_comp <> '7' AND cab.tipo_comp <> '102' AND cab.tipo_comp <> '103' AND cab.tipo_comp <> '101'
                AND det.id_comp NOT IN ({$placeholders})
                {$consolidatedFilter} {$otherEntitiesFilter}
                AND det.centrocosto LIKE ? AND det.cuenta != ''
              {$grouping}
              ORDER BY cab.fecha ASC, cab.tipo_comp ASC, cab.numerotipo ASC{$order}",
            [$account, $criteria->dateFrom, $criteria->dateTo, ...$reversals, ...$otherEntities, '%'.$criteria->costCenter.'%'],
        );
    }

    /**
     * The name of the account's heading row, as the legacy
     * `buscacuentacont()` gave it: from the old chart (`cuentas`) only, of any
     * type, so an account only in the NICSP chart has none.
     */
    private function oldChartName(string $account): string
    {
        $rows = Query::select($this->entity, 'SELECT nombre FROM cuentas WHERE cuenta = ?', [$account]);

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['nombre'];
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
            $row = Query::select($this->entity, 'SELECT nombre, codigo, id_cat FROM tipo_comprobante WHERE codigo = ? + 0', [$type])[0] ?? null;
            $this->voucherTypes[$type] = [
                'name' => (string) ($row['nombre'] ?? ''),
                'code' => (string) ($row['codigo'] ?? $type),
                'category' => (string) ($row['id_cat'] ?? ''),
            ];
        }

        return $this->voucherTypes[$type];
    }

    /**
     * Leaves out the cost centers of the other entities (`entidad = 'N'`).
     *
     * @return array{0: string, 1: list<string>}
     */
    private function otherEntitiesFilter(string $table): array
    {
        $codes = array_map(
            fn (array $row): string => (string) $row['id_cc'],
            Query::select($this->entity, "SELECT id_cc FROM centrocosto WHERE entidad = 'N'"),
        );

        return [implode(' ', array_fill(0, count($codes), "AND {$table}.centrocosto <> ?")), $codes];
    }

    /**
     * The document references (`id_comp`) to leave out: with Sin reversión,
     * every reversal dated in the period and the document it reverses. When
     * there are none the list holds a blank, as the legacy `NOT IN ('')`
     * did, which leaves out the lines with no reference.
     *
     * @return non-empty-list<string>
     */
    private function reversedDocuments(AccountRangeLedgerCriteria $criteria): array
    {
        $documents = [];
        if ($criteria->withoutReversals) {
            foreach (Query::select(
                $this->entity,
                "SELECT tipo_comp, numerotipo FROM comprobante_cab WHERE tipo_comp > 2000 AND fecha BETWEEN ? AND ? AND estado = '1' ORDER BY tipo_comp, numerotipo",
                [$criteria->dateFrom, $criteria->dateTo],
            ) as $row) {
                $documents[] = "{$row['tipo_comp']} {$row['numerotipo']}";
                $documents[] = ((int) $row['tipo_comp'] - 2000).' '.$row['numerotipo'];
            }
        }

        return $documents === [] ? [''] : $documents;
    }
}
