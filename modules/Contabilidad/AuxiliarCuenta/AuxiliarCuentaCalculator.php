<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuenta;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\LegacyNames;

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

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    public function calculate(AuxiliarCuentaCriteria $criteria): AuxiliarCuentaResult
    {
        $costCenter = '%'.$criteria->costCenter.'%';
        $otherEntities = $criteria->consolidated ? [] : $this->otherEntities();

        $openingVouchers = 0.0;
        if (strlen($criteria->account) >= self::OPENING_VOUCHER_MIN_DIGITS) {
            $query = $this->vouchers()
                ->selectRaw('det.cuenta, (SUM(det.valdebito) - SUM(det.valcredito)) AS saldof')
                ->where('det.cuenta', $criteria->account)
                ->where('cab.estado', '1')
                ->where('cab.tipo_comp', '102');
            $this->forTheEntity($query, $criteria->consolidated, $otherEntities)
                ->where('det.centrocosto', 'like', $costCenter)
                ->where('det.cuenta', '!=', '')
                ->groupBy('det.cuenta')
                ->orderBy('cab.tipo_comp')
                ->orderBy('cab.numerotipo')
                ->orderBy('det.id_det');
            $rows = $this->rows($query);
            $openingVouchers = (float) ($rows[0]['saldof'] ?? 0);
        }

        $query = $this->vouchers()
            ->selectRaw('det.cuenta, (SUM(det.valdebito) - SUM(det.valcredito)) AS saldof')
            ->where('det.cuenta', $criteria->account)
            ->whereBetween('cab.fecha', ['', $criteria->dayBefore()])
            ->where(fn (Builder $query): Builder => $query->where('det.valdebito', '>', 0)->orWhere('det.valcredito', '>', 0))
            ->tap(fn (Builder $query): Builder => $this->withoutTypes($query, ['102', '100', '101', '103', '104']))
            ->where('cab.estado', '1');
        $this->forTheEntity($query, $criteria->consolidated, $otherEntities)
            ->where('det.centrocosto', 'like', $costCenter)
            ->where('det.cuenta', '!=', '')
            ->orderBy('cab.tipo_comp')
            ->orderBy('cab.numerotipo')
            ->orderBy('det.id_det');
        $rows = $this->rows($query);
        $priorMovements = (float) ($rows === [] ? 0 : $rows[array_key_last($rows)]['saldof']);

        $openingBalance = round($openingVouchers + $priorMovements, 2);

        $reversals = $this->reversedDocuments($criteria);
        $query = $this->vouchers()
            ->select('cab.numerotipo', 'cab.tipo_comp', 'cab.fecha', 'cab.concepto', 'det.cuenta', 'det.tercero', 'det.centrocosto', 'det.detalle')
            ->where('det.cuenta', $criteria->account)
            ->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
            ->where('cab.estado', '1')
            ->whereNotIn('det.id_comp', $reversals);
        if ((int) substr($criteria->dateFrom, 0, 4) > self::LAST_YEAR_WITH_TYPE_7) {
            $query->where('cab.tipo_comp', '<>', '7');
        }
        $query->tap(fn (Builder $query): Builder => $this->withoutTypes($query, ['102', '103', '101']));
        $this->forTheEntity($query, $criteria->consolidated, $otherEntities);
        if (! $criteria->includeClosing) {
            $query->whereRaw('det.tipo_comp <> 13');
        }
        $query->where('det.centrocosto', 'like', $costCenter)->where('det.cuenta', '!=', '');
        if ($criteria->summarized) {
            $query->selectRaw('SUM(det.valdebito) AS valdebito, SUM(det.valcredito) AS valcredito')->groupBy('cab.numerotipo', 'cab.tipo_comp');
        } else {
            $query->addSelect('det.valdebito', 'det.valcredito');
        }
        $query->orderBy('cab.fecha')->orderBy('cab.tipo_comp')->orderBy('cab.numerotipo');
        if (! $criteria->summarized) {
            $query->orderBy('det.id_det');
        }
        $rows = $this->rows($query);

        $this->names->preload(array_column($rows, 'cuenta'), array_column($rows, 'tercero'));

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
     * Unless consolidated, leaves out type 19 and the cost centers of the
     * other entities.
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
    private function reversedDocuments(AuxiliarCuentaCriteria $criteria): array
    {
        $documents = [];
        if ($criteria->withoutReversals) {
            $reversals = $this->db->table('comprobante_cab')
                ->select('tipo_comp', 'numerotipo')
                ->where('tipo_comp', '>', 2000)
                ->whereBetween('fecha', [$criteria->dateFrom, $criteria->dateTo])
                ->where('estado', '1')
                ->orderBy('tipo_comp')
                ->orderBy('numerotipo')
                ->get();
            foreach ($reversals as $row) {
                $documents[] = "{$row->tipo_comp} {$row->numerotipo}";
                $documents[] = ((int) $row->tipo_comp - 2000).' '.$row->numerotipo;
            }
        }

        return $documents === [] ? [''] : $documents;
    }
}
