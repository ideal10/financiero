<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuenta;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

/**
 * Builds an account ledger the way the legacy Auxiliar por Cuenta screen
 * (`cont-auxiliarcuenta.php`) did, so both give the same numbers. Its rules
 * differ from the trial balance's, and are kept as they were:
 *
 * - the opening balance is every movement before the period, from the first
 *   voucher on (the opening vouchers 7 and closing vouchers 13 included; 100
 *   to 104 not), plus, only for accounts of more than 8 digits, every opening
 *   voucher (type 102) whatever its date;
 * - the period leaves out the types 101, 102 and 103 (and 7 after 2017), but
 *   not 100 or 104, and counts zero and negative amounts;
 * - voucher lines with no document reference (`id_comp`) are left out
 *   whenever no reversed document is (the legacy `NOT IN ('')`);
 * - entries are in date order. The legacy screen sorted by date only, so its
 *   same-day order changed from one run to the next; here they follow the
 *   voucher type and number, then the line.
 */
final class AuxiliarCuentaCalculator
{
    /** Accounts longer than this also add the opening vouchers to their opening balance. */
    private const int OPENING_VOUCHER_MIN_DIGITS = 9;

    /** The year from which the period leaves out the opening vouchers of type 7. */
    private const int LAST_YEAR_WITH_TYPE_7 = 2017;

    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $voucherTypes = [];

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $entity)
    {
        $this->names = new LegacyNames($entity);
    }

    public function calculate(AuxiliarCuentaCriteria $criteria): AuxiliarCuentaResult
    {
        $costCenter = '%'.$criteria->costCenter.'%';
        [$otherEntitiesFilter, $otherEntities] = $criteria->consolidated ? ['', []] : $this->otherEntitiesFilter('comprobante_det');
        $consolidatedFilter = $criteria->consolidated ? '' : 'AND comprobante_det.tipo_comp <> 19';

        $openingVouchers = 0.0;
        if (strlen($criteria->account) >= self::OPENING_VOUCHER_MIN_DIGITS) {
            $rows = Query::select(
                $this->entity,
                "SELECT comprobante_det.cuenta, (SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito)) AS saldof
                   FROM comprobante_cab, comprobante_det
                  WHERE comprobante_det.cuenta = ?
                    AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                    AND comprobante_cab.estado = '1' AND comprobante_cab.tipo_comp = '102'
                    {$consolidatedFilter} {$otherEntitiesFilter}
                    AND comprobante_det.centrocosto LIKE ? AND comprobante_det.cuenta != ''
                  GROUP BY comprobante_det.cuenta
                  ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
                [$criteria->account, ...$otherEntities, $costCenter],
            );
            $openingVouchers = (float) ($rows[0]['saldof'] ?? 0);
        }

        $rows = Query::select(
            $this->entity,
            "SELECT comprobante_det.cuenta, (SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito)) AS saldof
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.cuenta = ?
                AND comprobante_cab.fecha BETWEEN '' AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp
                AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.tipo_comp <> '102' AND comprobante_cab.tipo_comp <> '100' AND comprobante_cab.tipo_comp <> '101'
                AND comprobante_cab.tipo_comp <> '103' AND comprobante_cab.tipo_comp <> '104'
                AND comprobante_cab.estado = '1'
                {$consolidatedFilter} {$otherEntitiesFilter}
                AND comprobante_det.centrocosto LIKE ? AND comprobante_det.cuenta != ''
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            [$criteria->account, $criteria->dayBefore(), ...$otherEntities, $costCenter],
        );
        $priorMovements = (float) ($rows === [] ? 0 : $rows[array_key_last($rows)]['saldof']);

        $openingBalance = round($openingVouchers + $priorMovements, 2);

        [$periodOtherEntitiesFilter, $periodOtherEntities] = $criteria->consolidated ? ['', []] : $this->otherEntitiesFilter('det');
        $reversals = $this->reversedDocuments($criteria);
        $reversalFilter = 'AND det.id_comp NOT IN ('.implode(', ', array_fill(0, count($reversals), '?')).')';
        $type7Filter = (int) substr($criteria->dateFrom, 0, 4) > self::LAST_YEAR_WITH_TYPE_7 ? "AND cab.tipo_comp <> '7'" : '';
        $periodConsolidatedFilter = $criteria->consolidated ? '' : 'AND det.tipo_comp <> 19';
        $closingFilter = $criteria->includeClosing ? '' : 'AND det.tipo_comp <> 13';
        [$amounts, $grouping, $order] = $criteria->summarized
            ? ['SUM(det.valdebito) AS valdebito, SUM(det.valcredito) AS valcredito', 'GROUP BY cab.numerotipo, cab.tipo_comp', '']
            : ['det.valdebito, det.valcredito', '', ', det.id_det ASC'];

        $rows = Query::select(
            $this->entity,
            "SELECT cab.numerotipo, cab.tipo_comp, cab.fecha, cab.concepto, det.cuenta, det.tercero, det.centrocosto, det.detalle, {$amounts}
               FROM comprobante_cab cab, comprobante_det det
              WHERE det.cuenta = ? AND cab.fecha BETWEEN ? AND ?
                AND det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
                AND cab.estado = '1' {$reversalFilter} {$type7Filter}
                AND cab.tipo_comp <> '102' AND cab.tipo_comp <> '103' AND cab.tipo_comp <> '101'
                {$periodConsolidatedFilter} {$periodOtherEntitiesFilter} {$closingFilter}
                AND det.centrocosto LIKE ? AND det.cuenta != ''
              {$grouping}
              ORDER BY cab.fecha ASC, cab.tipo_comp ASC, cab.numerotipo ASC{$order}",
            [$criteria->account, $criteria->dateFrom, $criteria->dateTo, ...$reversals, ...$periodOtherEntities, $costCenter],
        );

        $entries = [];
        $balance = $openingBalance;
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        foreach ($rows as $row) {
            $debit = (float) ($row['valdebito'] ?? 0);
            $credit = (float) ($row['valcredito'] ?? 0);
            $balanceAfter = $balance + $debit - $credit;
            $account = (string) $row['cuenta'];
            $thirdParty = (string) ($row['tercero'] ?? '');
            $voucherType = $this->voucherType((string) $row['tipo_comp']);
            $entries[] = new AuxiliarCuentaEntry(
                date: (string) $row['fecha'],
                voucherType: (int) $row['tipo_comp'],
                voucherTypeName: $voucherType['name'],
                voucherNumber: (string) $row['numerotipo'],
                account: $account,
                accountName: $this->accountName($account),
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

        return new AuxiliarCuentaResult(
            account: $criteria->account,
            accountName: $this->accountName($criteria->account),
            openingBalance: $openingBalance,
            entries: $entries,
            totalDebits: $totalDebits,
            totalCredits: $totalCredits,
            closingBalance: $openingBalance + $totalDebits - $totalCredits,
        );
    }

    /**
     * The account's name as the legacy `buscacuenta()` gave it (LegacyNames).
     */
    public function accountName(string $account): string
    {
        return $this->names->account($account);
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
    private function reversedDocuments(AuxiliarCuentaCriteria $criteria): array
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
