<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator;
use Modules\Contabilidad\BalancePrueba\Valor;

/**
 * Computes the Libro mayor y balances exactly as the legacy
 * cont-mayorybalance.php did, including its quirks, which are kept on
 * purpose (see docs/es/contabilidad/libros-oficiales.md):
 *
 * - the month's movements leave out the voucher types 7, 100 to 104 and,
 *   without Cierre, 13; type 19 counts;
 * - the opening balance is every opening voucher (type 102, or 7 when the
 *   entity has no type 102), whatever its date, plus the movements from
 *   2018-01-01 to the day before the month, which include types 13 and 19;
 *   its debits and credits are kept apart, not netted;
 * - without Consolidado, the cost centers of other entities
 *   (`centrocosto.entidad = 'N'`) are left out of the month's movements and
 *   of the earlier ones, but not of the opening vouchers;
 * - the cost center is matched anywhere in the line's cost center
 *   (`LIKE '%01%'`), and Consolidado ignores it;
 * - only lines with a debit or a credit above zero count;
 * - an account outside the active chart at the report's level is shown only
 *   when it has both movements in the month and an opening balance (the
 *   legacy temporary table refused its row otherwise), though its amounts
 *   always add up into its parents;
 * - an account whose name has an apostrophe is not shown (it broke the
 *   INSERT into that table), and names are cut to 100 characters;
 * - amounts the legacy screen computed in PHP keep 14 significant digits.
 */
final class LibroMayorCalculator
{
    /** The movements before this day never count (a fixed date in the legacy screen). */
    public const string LEDGER_START = '2018-01-01';

    /** The account range the legacy screen always used, compared as text. */
    private const string FIRST_ACCOUNT = '1';

    private const string LAST_ACCOUNT = '99999999999';

    /** The legacy temporary table kept account names in a VARCHAR(100). */
    private const int NAME_LENGTH = 100;

    public function __construct(private readonly Connection $db, private readonly BalancePruebaCalculator $trialBalance)
    {
    }

    /**
     * The active account levels, by id: the number of digits of an account
     * at each level.
     *
     * @return array<int, int>
     */
    public function levels(): array
    {
        return $this->trialBalance->levels();
    }

    public function calculate(LibroMayorCriteria $criteria): LibroMayorResult
    {
        $digitsByPosition = array_values($this->levels());
        $digits = $digitsByPosition[$criteria->level - 1] ?? 1;

        /** @var array<array-key, SaldoLibroMayor> $balances */
        $balances = [];
        $charted = $this->db->table('cuentasnicsp')
            ->distinct()
            ->select('cuenta')
            ->where('estado', 'S')
            ->whereRaw('LENGTH(cuenta) = ?', [$digits])
            ->orderBy('cuenta')
            ->get();
        foreach ($charted as $row) {
            $balances[(string) $row->cuenta] = SaldoLibroMayor::zero((string) $row->cuenta);
        }

        $costCenter = '%'.$criteria->costCenterFilter().'%';
        $otherEntities = $criteria->consolidated ? [] : $this->otherEntities();

        $query = $this->lines($digits)
            ->whereBetween('cab.fecha', [$criteria->dateFrom(), $criteria->dateTo()])
            ->whereRaw('det.tipo_comp NOT IN (7, 102, 100, 101, 103, 104)');
        $this->withoutCostCenters($query, $otherEntities);
        if (! $criteria->includeClosing) {
            $query->whereRaw('det.tipo_comp <> 13');
        }
        $movements = $query->where('det.centrocosto', 'like', $costCenter)->get();
        foreach ($movements as $row) {
            $balance = $balances[(string) $row->cuenta] ??= new SaldoLibroMayor((string) $row->cuenta);
            $balance->debits = $balance->debits->add((float) $row->debito, false);
            $balance->credits = $balance->credits->add((float) $row->credito, false);
        }

        $opening = $this->lines($digits)
            ->where('det.tipo_comp', $this->openingVoucherType())
            ->where('det.centrocosto', 'like', $costCenter)
            ->get();
        foreach ($opening as $row) {
            $balance = $balances[(string) $row->cuenta] ??= new SaldoLibroMayor((string) $row->cuenta);
            $balance->openingDebits = $balance->openingDebits->add((float) $row->debito, false);
            $balance->openingCredits = $balance->openingCredits->add((float) $row->credito, false);
        }

        if ($criteria->dayBefore() >= self::LEDGER_START) {
            $query = $this->lines($digits)
                ->whereRaw('det.tipo_comp NOT IN (100, 101, 103, 102, 104, 7)')
                ->where('det.cuenta', '<>', '');
            $prior = $this->withoutCostCenters($query, $otherEntities)
                ->whereBetween('cab.fecha', [self::LEDGER_START, $criteria->dayBefore()])
                ->where('det.centrocosto', 'like', $costCenter)
                ->get();
            foreach ($prior as $row) {
                $balance = $balances[(string) $row->cuenta] ??= new SaldoLibroMayor((string) $row->cuenta);
                $balance->openingDebits = $balance->openingDebits->add((float) $row->debito, true);
                $balance->openingCredits = $balance->openingCredits->add((float) $row->credito, true);
            }
        }

        $balances = $this->rollUp($balances, array_slice($digitsByPosition, 0, max(0, $criteria->level - 1)));

        return $this->result($balances, $digits);
    }

    /**
     * Adds every account into its parents at the levels above the report's,
     * one level at a time, as the legacy screen did: each pass sees the
     * accounts that existed when it started, and an account as long as the
     * level adds into itself.
     *
     * @param  array<array-key, SaldoLibroMayor>  $balances
     * @param  list<int>  $parentDigits
     * @return array<array-key, SaldoLibroMayor>
     */
    private function rollUp(array $balances, array $parentDigits): array
    {
        foreach ($parentDigits as $length) {
            foreach (array_keys($balances) as $key) {
                $child = $balances[$key];
                if (strlen($child->code) < $length) {
                    continue;
                }
                $parentCode = substr($child->code, 0, $length);
                $parent = $balances[$parentCode] ??= SaldoLibroMayor::zero($parentCode);
                $amounts = [$child->openingDebits->value(), $child->openingCredits->value(), $child->debits->value(), $child->credits->value()];
                $parent->openingDebits = $parent->openingDebits->add($amounts[0], true);
                $parent->openingCredits = $parent->openingCredits->add($amounts[1], true);
                $parent->debits = $parent->debits->add($amounts[2], true);
                $parent->credits = $parent->credits->add($amounts[3], true);
            }
        }

        return $balances;
    }

    /**
     * @param  array<array-key, SaldoLibroMayor>  $balances
     */
    private function result(array $balances, int $digits): LibroMayorResult
    {
        $balances = array_filter($balances, fn (SaldoLibroMayor $balance): bool => $balance->isShown());
        $names = $this->accountNames(array_map(fn (SaldoLibroMayor $balance): string => $balance->code, array_values($balances)));

        $lines = [];
        foreach ($balances as $balance) {
            $name = $names[$balance->code] ?? '';
            if (str_contains($name, "'")) {
                continue;
            }
            $closing = $balance->openingDebits->value() - $balance->openingCredits->value() + $balance->debits->value() - $balance->credits->value();
            $lines[] = new LibroMayorLine(
                $balance->code,
                mb_substr($name, 0, self::NAME_LENGTH),
                $balance->openingDebits->stored(),
                $balance->openingCredits->stored(),
                $balance->debits->stored(),
                $balance->credits->stored(),
                $closing < 0 ? 0.0 : Valor::computed($closing)->stored(),
                $closing < 0 ? Valor::computed($closing * -1)->stored() : 0.0,
                strlen($balance->code) === $digits,
            );
        }
        usort($lines, fn (LibroMayorLine $a, LibroMayorLine $b): int => strcmp($a->accountCode, $b->accountCode));

        return LibroMayorResult::fromLines($lines);
    }

    /**
     * The active vouchers' lines with a debit or a credit, summed by account
     * cut to the digits of the level, within the account range the legacy
     * screen always used, in account order. The caller adds the rest of the
     * filters. The state is compared with the number 1, as the legacy queries did:
     * `estado` is text, so compared with the text '1' the database picks
     * another index and adds the amounts up in another order, which moves
     * their last digits.
     */
    private function lines(int $digits): Builder
    {
        $account = "SUBSTR(det.cuenta, 1, {$digits})";

        return $this->db->table('comprobante_det as det')
            ->join('comprobante_cab as cab', fn (JoinClause $join) => $join->on('cab.tipo_comp', '=', 'det.tipo_comp')->on('det.numerotipo', '=', 'cab.numerotipo'))
            ->selectRaw("{$account} AS cuenta, SUM(det.valdebito) AS debito, SUM(det.valcredito) AS credito")
            ->whereRaw('cab.estado = 1')
            ->where(fn (Builder $amount): Builder => $amount->where('det.valdebito', '>', 0)->orWhere('det.valcredito', '>', 0))
            ->whereRaw("{$account} >= ?", [self::FIRST_ACCOUNT])
            ->whereRaw("{$account} <= ?", [self::LAST_ACCOUNT])
            ->groupByRaw($account)
            ->orderBy('det.cuenta');
    }

    /**
     * The opening vouchers' type: 102 when the entity has it, 7 otherwise.
     */
    private function openingVoucherType(): int
    {
        return $this->db->table('tipo_comprobante')->select('codigo')->whereRaw('codigo = 102')->get()->isEmpty() ? 7 : 102;
    }

    /**
     * The names as the legacy `existecuentanicsp()` gave them: from the NICSP
     * chart, whatever the account's type or status.
     *
     * @param  list<string>  $codes
     * @return array<string, string>
     */
    private function accountNames(array $codes): array
    {
        $names = [];
        foreach (array_chunk($codes, 500) as $chunk) {
            $rows = $this->db->table('cuentasnicsp')->select('cuenta', 'nombre')->whereIn('cuenta', $chunk)->get();
            foreach ($rows as $row) {
                $names[(string) $row->cuenta] = (string) $row->nombre;
            }
        }

        return $names;
    }

    /**
     * Leaves out the lines of the given cost centers.
     *
     * @param  list<string>  $costCenters
     */
    private function withoutCostCenters(Builder $query, array $costCenters): Builder
    {
        foreach ($costCenters as $costCenter) {
            $query->where('det.centrocosto', '<>', $costCenter);
        }

        return $query;
    }

    /**
     * The cost centers of other entities.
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
}
