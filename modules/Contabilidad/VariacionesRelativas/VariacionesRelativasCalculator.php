<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

use Modules\Contabilidad\RazonabilidadSaldos\RazonabilidadSaldosCalculator;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\QueryException;

/**
 * Builds the Variaciones relativas report as the legacy screen
 * (`cont-variacionesRelativas.php`) did, with its queries run as they were,
 * over the active vouchers (`estado = 1`) of every account from 1 to
 * 9999999999999 cut to the digits of the fifth active level. For each of the
 * chosen fiscal year ("actual") and the one before ("anterior"):
 *
 * 1. the period's movements (debits minus credits), without the opening,
 *    closing and adjustment vouchers (types 7, 13, 19 and 100 to 104);
 * 2. the opening balance: every opening voucher (type 102 when the entity
 *    has it, else 7), of any date, so both years add the same openings;
 * 3. plus, when the period starts after January 1, 2018, the movements from
 *    that day to the day before the period, without types 7, 19 and 100 to
 *    104, nor lines without account.
 *
 * The opening and the earlier movements leave out the lines of the cost
 * centers that are not the entity (`centrocosto.entidad = 'N'`) and those
 * without cost center; the period's movements do not. The active NICSP
 * accounts of that length start at zero, each account is added into its
 * parents of the first four levels with the legacy loop (see
 * RazonabilidadSaldosCalculator::rollUp()), and the accounts with a
 * balance in either year are the rows. The legacy screen wrote them into a
 * temporary table with unescaped SQL and read them back in code order, so
 * an account whose name breaks the quoting, or that only had amounts in one
 * of the years, never showed, the names were cut to 100 characters and the
 * amounts to PHP's 14 significant digits. Every legacy quirk is kept (see
 * docs/es/contabilidad/variaciones-relativas.md); each has its own test.
 */
final class VariacionesRelativasCalculator
{
    /** The hidden "nivel" of the legacy form: the fifth active level, by position. */
    private const int LEVEL = 4;

    /** The legacy cuenta1 and cuenta2. */
    private const string ACCOUNT_FROM = '1';

    private const string ACCOUNT_TO = '9999999999999';

    /** The movements before the period were added up from this day. */
    private const string PREVIOUS_MOVEMENTS_FROM = '2018-01-01';

    /** The `nombrecuenta` column of the legacy temporary table. */
    private const int NAME_LENGTH = 100;

    public function __construct(private readonly Connection $db)
    {
    }

    public function calculate(VariacionesRelativasCriteria $criteria): VariacionesRelativasResult
    {
        $levels = $this->db->table('nivelesctas')
            ->where('estado', 'S')
            ->orderBy('id_nivel')
            ->pluck('posiciones')
            ->map(fn (mixed $positions): int => (int) $positions)
            ->all();
        if (! isset($levels[self::LEVEL])) {
            /* The legacy queries came out with an empty length and failed. */
            return new VariacionesRelativasResult([]);
        }
        $digits = $levels[self::LEVEL];

        /**
         * Keyed as the legacy $pctasb: PHP turns the numeric codes into
         * integer keys, and the order the codes come in decides what the
         * roll-up reads. A null amount is one the legacy array never set.
         *
         * @var array<array-key, array{account: string, previous: float|null, current: float|null}> $balances
         */
        $balances = [];
        foreach ($this->chartAccounts($digits) as $account) {
            $balances[$account] = ['account' => $account, 'previous' => 0.0, 'current' => 0.0];
        }

        $excludedCostCenters = $this->excludedCostCenters();
        $openingType = $this->openingVoucherType();
        foreach ([
            'current' => [$criteria->dateFrom(), $criteria->dateTo()],
            'previous' => [$criteria->previousDateFrom(), $criteria->previousDateTo()],
        ] as $column => [$from, $to]) {
            $amounts = [
                ...$this->periodMovements($digits, $from, $to),
                ...$this->openingBalances($digits, $openingType, $excludedCostCenters),
            ];
            $dayBefore = (new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');
            if ($dayBefore >= self::PREVIOUS_MOVEMENTS_FROM) {
                $amounts = [...$amounts, ...$this->earlierMovements($digits, $dayBefore, $excludedCostCenters)];
            }
            foreach ($amounts as [$account, $amount]) {
                $balances[$account] ??= ['account' => $account, 'previous' => null, 'current' => null];
                $balances[$account][$column] = ($balances[$account][$column] ?? 0) + $amount;
            }
        }

        $this->rollUp($balances, array_slice($levels, 0, self::LEVEL));

        return new VariacionesRelativasResult($this->lines(
            $balances,
            $digits,
            (new NotaCuentaRepository($this->db))->accountsWithNotes($criteria->fiscalYear, $criteria->period->code),
        ));
    }

    /**
     * The legacy roll-up: for each of the first four levels, every account
     * there at the start of the pass is added into its code cut to that
     * level, reading the amounts as they change, so an account exactly as
     * long as a level is added into itself. Adding sets both amounts of the
     * parent (an unset one counts as zero).
     *
     * @param  array<array-key, array{account: string, previous: float|null, current: float|null}>  $balances
     * @param  list<int>  $levels
     */
    private function rollUp(array &$balances, array $levels): void
    {
        foreach ($levels as $length) {
            foreach (array_keys($balances) as $key) {
                $account = $balances[$key]['account'];
                if (strlen($account) < $length) {
                    continue;
                }
                $parent = substr($account, 0, $length);
                if ($parent === '') {
                    continue;
                }
                $balances[$parent] ??= ['account' => $parent, 'previous' => null, 'current' => null];
                $balances[$parent]['previous'] = ($balances[$parent]['previous'] ?? 0.0) + ($balances[$key]['previous'] ?? 0.0);
                $balances[$parent]['current'] = ($balances[$parent]['current'] ?? 0.0) + ($balances[$key]['current'] ?? 0.0);
            }
        }
    }

    /**
     * The rows of the legacy temporary table, in its order (`ORDER BY
     * cuenta`).
     *
     * @param  array<array-key, array{account: string, previous: float|null, current: float|null}>  $balances
     * @param  array<string, true>  $notes
     * @return list<VariacionesRelativasLine>
     */
    private function lines(array $balances, int $digits, array $notes): array
    {
        $names = $this->accountNames();

        $lines = [];
        foreach ($balances as $balance) {
            ['account' => $account, 'previous' => $previous, 'current' => $current] = $balance;
            if (($previous === null || $previous == 0) && ($current === null || $current == 0)) {
                continue;
            }
            $name = RazonabilidadSaldosCalculator::sqlStringValue($names[self::lookupKey($account)] ?? '');
            /* An unset amount left a gap in the legacy insert, which failed. */
            if ($previous === null || $current === null || $name === null || RazonabilidadSaldosCalculator::sqlStringValue($account) === null) {
                continue;
            }

            $lines[] = new VariacionesRelativasLine(
                account: $account,
                name: mb_substr($name, 0, self::NAME_LENGTH, 'UTF-8'),
                previousBalance: self::storedAmount($previous),
                currentBalance: self::storedAmount($current),
                isDetail: strlen($account) === $digits,
                hasNote: strlen($account) === $digits && ctype_digit($account) && isset($notes[(string) (int) $account]),
            );
        }
        usort($lines, fn (VariacionesRelativasLine $a, VariacionesRelativasLine $b): int => strcmp($a->account, $b->account));

        return $lines;
    }

    /**
     * The period's movements, each account's debits minus credits.
     *
     * @return list<array{string, float}>
     */
    private function periodMovements(int $digits, string $from, string $to): array
    {
        return $this->amounts($this->balances($digits)
            ->whereBetween('cab.fecha', [$from, $to])
            ->whereRaw('det.tipo_comp <> 7 AND det.tipo_comp <> 102 AND det.tipo_comp <> 100 AND det.tipo_comp <> 101 AND det.tipo_comp <> 103 AND det.tipo_comp <> 104 AND det.tipo_comp <> 13 AND det.tipo_comp <> 19'));
    }

    /**
     * Every opening voucher, of any date.
     *
     * @param  list<string>  $excludedCostCenters
     * @return list<array{string, float}>
     */
    private function openingBalances(int $digits, string $openingType, array $excludedCostCenters): array
    {
        $query = $this->balances($digits)
            ->where('det.tipo_comp', $openingType)
            ->where('det.centrocosto', 'like', '%%')
            ->whereRaw('det.tipo_comp <> 19');
        foreach ($excludedCostCenters as $costCenter) {
            $query->where('det.centrocosto', '<>', $costCenter);
        }

        return $this->amounts($query);
    }

    /**
     * The movements from January 1, 2018 to the day before the period.
     *
     * @param  list<string>  $excludedCostCenters
     * @return list<array{string, float}>
     */
    private function earlierMovements(int $digits, string $dayBefore, array $excludedCostCenters): array
    {
        $query = $this->balances($digits)
            ->whereRaw('det.tipo_comp <> 100 AND det.tipo_comp <> 101 AND det.tipo_comp <> 103 AND det.tipo_comp <> 102 AND det.tipo_comp <> 104')
            ->where('det.cuenta', '!=', '')
            ->whereRaw('det.tipo_comp <> 7 AND det.tipo_comp <> 19');
        foreach ($excludedCostCenters as $costCenter) {
            $query->where('det.centrocosto', '<>', $costCenter);
        }

        return $this->amounts($query
            ->whereBetween('cab.fecha', [self::PREVIOUS_MOVEMENTS_FROM, $dayBefore])
            ->where('det.centrocosto', 'like', '%%'));
    }

    /**
     * The balance (debits minus credits) of the active vouchers' lines with
     * an amount, by account cut to the digits of the level, within the
     * account range and in account order. The caller adds the rest of the
     * filters. The state is compared with the number 1, as the legacy queries did:
     * `estado` is text, so compared with the text '1' the database picks
     * another index and adds the amounts up in another order, which moves
     * their last digits.
     */
    private function balances(int $digits): Builder
    {
        $account = "SUBSTR(det.cuenta, 1, {$digits})";

        return $this->db->table('comprobante_det as det')
            ->join('comprobante_cab as cab', fn (JoinClause $join) => $join->on('cab.tipo_comp', '=', 'det.tipo_comp')->on('det.numerotipo', '=', 'cab.numerotipo'))
            ->distinct()
            ->selectRaw("{$account} AS account, CAST(SUM(det.valdebito) - SUM(det.valcredito) AS CHAR) AS balance")
            ->whereRaw('cab.estado = 1')
            ->where(fn (Builder $amount): Builder => $amount->where('det.valdebito', '>', 0)->orWhere('det.valcredito', '>', 0))
            ->whereRaw("{$account} >= ?", [self::ACCOUNT_FROM])
            ->whereRaw("{$account} <= ?", [self::ACCOUNT_TO])
            ->groupByRaw($account)
            ->orderBy('det.cuenta');
    }

    /**
     * @return list<array{string, float}>
     */
    private function amounts(Builder $query): array
    {
        return $query->get()
            ->map(fn (object $row): array => [(string) $row->account, (float) $row->balance])
            ->all();
    }

    /**
     * The active NICSP accounts of the given length, in the order the legacy
     * query listed them.
     *
     * @return list<string>
     */
    private function chartAccounts(int $digits): array
    {
        return $this->db->table('cuentasnicsp')
            ->distinct()
            ->select('cuenta', 'tipo')
            ->where('estado', 'S')
            ->whereRaw("LENGTH(cuenta) = {$digits}")
            ->whereRaw("LEFT(cuenta, {$digits}) >= ?", [self::ACCOUNT_FROM])
            ->whereRaw("LEFT(cuenta, {$digits}) <= ?", [self::ACCOUNT_TO])
            ->groupBy('cuenta', 'tipo')
            ->orderBy('cuenta')
            ->get()
            ->map(fn (object $row): string => (string) $row->cuenta)
            ->all();
    }

    /**
     * The cost centers that are not the entity. An entity without the table
     * excludes none, as the failed legacy query did.
     *
     * @return list<string>
     */
    private function excludedCostCenters(): array
    {
        try {
            $codes = $this->db->table('centrocosto')->where('entidad', 'N')->pluck('id_cc');
        } catch (QueryException) {
            return [];
        }

        return $codes->map(fn (mixed $code): string => (string) $code)->all();
    }

    /**
     * The opening voucher type: 102 (NICSP) when the entity has it, else 7.
     */
    private function openingVoucherType(): string
    {
        $row = (array) $this->db->table('tipo_comprobante')->select('codigo')->whereRaw('codigo = 102')->get()->first();

        return $row !== [] && (string) $row['codigo'] !== '' ? '102' : '7';
    }

    /**
     * Each NICSP account's name, by lookupKey(): that of its last row, as
     * existecuentanicsp() (funciones.inc) took it.
     *
     * @return array<string, string>
     */
    private function accountNames(): array
    {
        $names = [];
        foreach ($this->db->table('cuentasnicsp')->select('cuenta', 'nombre')->get() as $row) {
            $names[self::lookupKey((string) $row->cuenta)] = (string) $row->nombre;
        }

        return $names;
    }

    /**
     * An account code as the database compared it (`cuenta = '…'`): trailing
     * spaces and case do not count.
     */
    private static function lookupKey(string $account): string
    {
        return mb_strtolower(rtrim($account, ' '), 'UTF-8');
    }

    /**
     * An amount as the legacy screen wrote it into the temporary table and
     * read it back: PHP's text of the float, 14 significant digits.
     */
    private static function storedAmount(float $amount): float
    {
        return (float) sprintf('%.14G', $amount);
    }
}
