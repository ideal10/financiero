<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

use Modules\Contabilidad\RazonabilidadSaldos\RazonabilidadSaldosCalculator;
use App\Query;
use DateTimeImmutable;
use mysqli;
use RuntimeException;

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
 * docs/es/variaciones-relativas.md); each has its own test.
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

    public function __construct(private readonly mysqli $entity)
    {
    }

    public function calculate(VariacionesRelativasCriteria $criteria): VariacionesRelativasResult
    {
        $levels = array_map(
            fn (array $row): int => (int) $row['posiciones'],
            Query::select($this->entity, "SELECT posiciones FROM nivelesctas WHERE estado = 'S' ORDER BY id_nivel"),
        );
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
            (new NotaCuentaRepository($this->entity))->accountsWithNotes($criteria->fiscalYear, $criteria->period->code),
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
        return $this->amounts(
            "SELECT DISTINCT SUBSTR(comprobante_det.cuenta, 1, {$digits}) AS account,
                    CAST(SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS CHAR) AS balance
               FROM comprobante_det, comprobante_cab
              WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = 1
                AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                AND comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101
                AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp <> 104 AND comprobante_det.tipo_comp <> 13 AND comprobante_det.tipo_comp <> 19
                AND SUBSTR(comprobante_det.cuenta, 1, {$digits}) >= ? AND SUBSTR(comprobante_det.cuenta, 1, {$digits}) <= ?
              GROUP BY SUBSTR(comprobante_det.cuenta, 1, {$digits})
              ORDER BY comprobante_det.cuenta",
            [$from, $to, self::ACCOUNT_FROM, self::ACCOUNT_TO],
        );
    }

    /**
     * Every opening voucher, of any date.
     *
     * @param  list<string>  $excludedCostCenters
     * @return list<array{string, float}>
     */
    private function openingBalances(int $digits, string $openingType, array $excludedCostCenters): array
    {
        $costCenters = str_repeat(' AND comprobante_det.centrocosto <> ?', count($excludedCostCenters));

        return $this->amounts(
            "SELECT DISTINCT SUBSTR(comprobante_det.cuenta, 1, {$digits}) AS account,
                    CAST(SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS CHAR) AS balance
               FROM comprobante_det, comprobante_cab
              WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = 1
                AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                AND comprobante_det.tipo_comp = ?
                AND SUBSTR(comprobante_det.cuenta, 1, {$digits}) >= ? AND SUBSTR(comprobante_det.cuenta, 1, {$digits}) <= ?
                AND comprobante_det.centrocosto LIKE '%%' AND comprobante_det.tipo_comp <> 19{$costCenters}
              GROUP BY SUBSTR(comprobante_det.cuenta, 1, {$digits})
              ORDER BY comprobante_det.cuenta",
            [$openingType, self::ACCOUNT_FROM, self::ACCOUNT_TO, ...$excludedCostCenters],
        );
    }

    /**
     * The movements from January 1, 2018 to the day before the period.
     *
     * @param  list<string>  $excludedCostCenters
     * @return list<array{string, float}>
     */
    private function earlierMovements(int $digits, string $dayBefore, array $excludedCostCenters): array
    {
        $costCenters = str_repeat(' AND comprobante_det.centrocosto <> ?', count($excludedCostCenters));

        return $this->amounts(
            "SELECT DISTINCT SUBSTR(comprobante_det.cuenta, 1, {$digits}) AS account,
                    CAST(SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS CHAR) AS balance
               FROM comprobante_det, comprobante_cab
              WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = 1
                AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103
                AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 104
                AND comprobante_det.cuenta != ''
                AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 19{$costCenters}
                AND comprobante_cab.fecha BETWEEN ? AND ?
                AND SUBSTR(comprobante_det.cuenta, 1, {$digits}) >= ? AND SUBSTR(comprobante_det.cuenta, 1, {$digits}) <= ?
                AND comprobante_det.centrocosto LIKE '%%'
              GROUP BY SUBSTR(comprobante_det.cuenta, 1, {$digits})
              ORDER BY comprobante_det.cuenta",
            [...$excludedCostCenters, self::PREVIOUS_MOVEMENTS_FROM, $dayBefore, self::ACCOUNT_FROM, self::ACCOUNT_TO],
        );
    }

    /**
     * @param  list<int|string>  $parameters
     * @return list<array{string, float}>
     */
    private function amounts(string $sql, array $parameters): array
    {
        return array_map(
            fn (array $row): array => [(string) $row['account'], (float) $row['balance']],
            Query::select($this->entity, $sql, $parameters),
        );
    }

    /**
     * The active NICSP accounts of the given length, in the order the legacy
     * query listed them.
     *
     * @return list<string>
     */
    private function chartAccounts(int $digits): array
    {
        return array_map(
            fn (array $row): string => (string) $row['cuenta'],
            Query::select(
                $this->entity,
                "SELECT DISTINCT cuenta, tipo FROM cuentasnicsp
                  WHERE estado = 'S' AND LENGTH(cuenta) = {$digits} AND LEFT(cuenta, {$digits}) >= ? AND LEFT(cuenta, {$digits}) <= ?
                  GROUP BY cuenta, tipo ORDER BY cuenta",
                [self::ACCOUNT_FROM, self::ACCOUNT_TO],
            ),
        );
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
            $rows = Query::select($this->entity, "SELECT id_cc FROM centrocosto WHERE entidad = 'N'");
        } catch (RuntimeException) {
            return [];
        }

        return array_map(fn (array $row): string => (string) $row['id_cc'], $rows);
    }

    /**
     * The opening voucher type: 102 (NICSP) when the entity has it, else 7.
     */
    private function openingVoucherType(): string
    {
        $row = Query::select($this->entity, 'SELECT codigo FROM tipo_comprobante WHERE codigo = 102')[0] ?? null;

        return $row !== null && (string) $row['codigo'] !== '' ? '102' : '7';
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
        foreach (Query::select($this->entity, 'SELECT cuenta, nombre FROM cuentasnicsp') as $row) {
            $names[self::lookupKey((string) $row['cuenta'])] = (string) $row['nombre'];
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
