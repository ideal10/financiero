<?php

declare(strict_types=1);

namespace Modules\Contabilidad\RazonabilidadSaldos;

use App\Query;
use DateTimeImmutable;
use mysqli;
use RuntimeException;

/**
 * Builds the Razonabilidad Saldos Finales report as the legacy screen
 * (`cont-razonabilidadsaldofinal.php`) did on PHP 7, with its queries run as
 * they were, over the active vouchers (`estado = 1`) of every account from 1
 * to 9999999999999 cut to the digits of the fifth active level:
 *
 * 1. the accounts of that length in the old chart (`cuentas`), at zero;
 * 2. the debits and credits of the period, without the opening, closing and
 *    adjustment vouchers (types 7 and 100 to 104);
 * 3. the opening balance: every opening voucher (type 102 when the entity
 *    has it, else 7), of any date;
 * 4. plus, when the period starts after January 1, 2018, the movements from
 *    that day to the day before the period, without those voucher types;
 * 5. each account is added into its parents of the first four levels, with
 *    the legacy loop, which reads the amounts as it changes them.
 *
 * The accounts with an opening balance, debits or credits are the rows. The
 * legacy screen wrote them into a temporary table with unescaped SQL and read
 * them back in code order, so an account whose name breaks the quoting, or
 * whose only date is null, never showed, the names were cut to 100
 * characters and the amounts to PHP's 14 significant digits. On PHP 8 the
 * legacy loop stopped with a TypeError when it added up the dates; here they
 * are only checked for what the insert needed. Every other legacy quirk is
 * kept (see docs/es/razonabilidad-saldos-finales.md); each has its own test.
 */
final class BalanceReasonablenessCalculator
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

    /** The warning margin of the legacy screen, on each side of zero. */
    private const float REVIEW_MARGIN = 0.1;

    public function __construct(private readonly mysqli $entity)
    {
    }

    public function calculate(BalanceReasonablenessCriteria $criteria): BalanceReasonablenessResult
    {
        $levels = array_map(
            fn (array $row): int => (int) $row['posiciones'],
            Query::select($this->entity, "SELECT posiciones FROM nivelesctas WHERE estado = 'S' ORDER BY id_nivel"),
        );
        if (! isset($levels[self::LEVEL])) {
            /* The legacy queries came out with an empty length and failed. */
            return new BalanceReasonablenessResult([]);
        }
        $digits = $levels[self::LEVEL];

        /**
         * Keyed as the legacy $pctasb: PHP turns the numeric codes into
         * integer keys, and the order the codes come in decides what the
         * roll-up below reads.
         *
         * @var array<array-key, array{account: string, opening: float, debits: float, credits: float, inserts: bool}> $balances
         */
        $balances = [];
        $touch = function (string $account) use (&$balances): void {
            $balances[$account] ??= ['account' => $account, 'opening' => 0.0, 'debits' => 0.0, 'credits' => 0.0, 'inserts' => false];
        };

        foreach ($this->chartAccounts($digits) as $account) {
            $balances[$account] = ['account' => $account, 'opening' => 0.0, 'debits' => 0.0, 'credits' => 0.0, 'inserts' => false];
        }

        $costCenterEquals = $criteria->costCenter === '' ? '' : ' AND comprobante_det.centrocosto = ?';
        $costCenter = $criteria->costCenter === '' ? [] : [$criteria->costCenter];
        $costCenterLike = '%'.$criteria->costCenter.'%';
        $accountRange = "SUBSTR(comprobante_det.cuenta, 1, {$digits}) >= ? AND SUBSTR(comprobante_det.cuenta, 1, {$digits}) <= ?";
        $excludedTypes = 'comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp <> 104';

        foreach (Query::select(
            $this->entity,
            "SELECT DISTINCT SUBSTR(comprobante_det.cuenta, 1, {$digits}) AS account,
                    CAST(SUM(comprobante_det.valdebito) AS CHAR) AS debits, CAST(SUM(comprobante_det.valcredito) AS CHAR) AS credits, comprobante_cab.fecha
               FROM comprobante_det, comprobante_cab
              WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = 1
                AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                AND comprobante_cab.fecha BETWEEN ? AND ?{$costCenterEquals}
                AND {$excludedTypes}
                AND {$accountRange}
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY SUBSTR(comprobante_det.cuenta, 1, {$digits})
              ORDER BY comprobante_det.cuenta",
            [$criteria->dateFrom, $criteria->dateTo, ...$costCenter, self::ACCOUNT_FROM, self::ACCOUNT_TO, $costCenterLike],
        ) as $row) {
            $account = (string) $row['account'];
            $touch($account);
            $balances[$account]['debits'] = (float) $row['debits'];
            $balances[$account]['credits'] = (float) $row['credits'];
            $balances[$account]['inserts'] = $row['fecha'] !== null && $row['fecha'] !== '';
        }

        foreach (Query::select(
            $this->entity,
            "SELECT DISTINCT SUBSTR(comprobante_det.cuenta, 1, {$digits}) AS account,
                    CAST(SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS CHAR) AS balance, comprobante_cab.fecha
               FROM comprobante_det, comprobante_cab
              WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = 1
                AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                AND comprobante_det.tipo_comp = ?{$costCenterEquals}
                AND {$accountRange}
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY SUBSTR(comprobante_det.cuenta, 1, {$digits})
              ORDER BY comprobante_det.cuenta",
            [$this->openingVoucherType(), ...$costCenter, self::ACCOUNT_FROM, self::ACCOUNT_TO, $costCenterLike],
        ) as $row) {
            $account = (string) $row['account'];
            $touch($account);
            $balances[$account]['opening'] = (float) $row['balance'];
            $balances[$account]['inserts'] = $row['fecha'] !== null && $row['fecha'] !== '';
        }

        $dayBefore = (new DateTimeImmutable($criteria->dateFrom))->modify('-1 day')->format('Y-m-d');
        if ($dayBefore >= self::PREVIOUS_MOVEMENTS_FROM) {
            foreach (Query::select(
                $this->entity,
                "SELECT DISTINCT SUBSTR(comprobante_det.cuenta, 1, {$digits}) AS account,
                        CAST(SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS CHAR) AS balance, comprobante_cab.fecha
                   FROM comprobante_det, comprobante_cab
                  WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                    AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                    AND comprobante_cab.estado = 1
                    AND {$excludedTypes}
                    AND comprobante_det.cuenta != ''
                    AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                    AND comprobante_cab.fecha BETWEEN ? AND ?{$costCenterEquals}
                    AND {$accountRange}
                    AND comprobante_det.centrocosto LIKE ?
                  GROUP BY SUBSTR(comprobante_det.cuenta, 1, {$digits})
                  ORDER BY comprobante_det.cuenta",
                [self::PREVIOUS_MOVEMENTS_FROM, $dayBefore, ...$costCenter, self::ACCOUNT_FROM, self::ACCOUNT_TO, $costCenterLike],
            ) as $row) {
                $account = (string) $row['account'];
                $touch($account);
                $balances[$account]['opening'] += (float) $row['balance'];
                $balances[$account]['inserts'] = $row['fecha'] !== null && $row['fecha'] !== '';
            }
        }

        $this->rollUp($balances, array_slice($levels, 0, self::LEVEL));

        return new BalanceReasonablenessResult($this->lines($balances, $digits));
    }

    /**
     * The legacy roll-up: for each of the first four levels, every account
     * there at the start of the pass is added into its code cut to that
     * level. The amounts are read from the array as it changes, so an
     * account whose code is exactly as long as a level (a code of 1, 2, 4 or
     * 6 digits in the vouchers) is added into itself, after whatever was
     * added into it earlier in that pass. Adding gave every parent a number
     * as its date, so a parent is always inserted.
     *
     * @param  array<array-key, array{account: string, opening: float, debits: float, credits: float, inserts: bool}>  $balances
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
                $balances[$parent] ??= ['account' => $parent, 'opening' => 0.0, 'debits' => 0.0, 'credits' => 0.0, 'inserts' => false];
                $balances[$parent]['opening'] += $balances[$key]['opening'];
                $balances[$parent]['debits'] += $balances[$key]['debits'];
                $balances[$parent]['credits'] += $balances[$key]['credits'];
                $balances[$parent]['inserts'] = true;
            }
        }
    }

    /**
     * The rows of the legacy temporary table, in its order (`ORDER BY
     * cuenta`), with what the screen read for each.
     *
     * @param  array<array-key, array{account: string, opening: float, debits: float, credits: float, inserts: bool}>  $balances
     * @return list<BalanceReasonablenessLine>
     */
    private function lines(array $balances, int $digits): array
    {
        $accounts = $this->chartOfAccounts();
        $chipBalances = $this->chipBalances();

        $lines = [];
        foreach ($balances as $balance) {
            if ($balance['opening'] == 0 && $balance['debits'] == 0 && $balance['credits'] == 0) {
                continue;
            }
            $account = $balance['account'];
            $key = self::lookupKey($account);
            $name = self::sqlStringValue($accounts[$key]['name'] ?? '');
            if (! $balance['inserts'] || $name === null || self::sqlStringValue($account) === null) {
                continue;
            }

            $closing = self::storedAmount($balance['opening'] + $balance['debits'] - $balance['credits']);
            $isDetail = strlen($account) === $digits;
            $nature = $accounts[$key]['nature'] ?? '';
            $needsReview = $isDetail && (in_array($account[0], ['2', '3', '4'], true)
                ? $closing > self::REVIEW_MARGIN && in_array($nature, ['CREDITO', 'credito'], true)
                : $closing < -self::REVIEW_MARGIN && in_array($nature, ['DEBITO', 'debito'], true));

            $lines[] = new BalanceReasonablenessLine(
                account: $account,
                name: mb_substr($name, 0, self::NAME_LENGTH, 'UTF-8'),
                openingBalance: self::storedAmount($balance['opening']),
                closingBalance: $closing,
                isDetail: $isDetail,
                needsReview: $needsReview,
                chipBalance: $chipBalances[$key] ?? null,
            );
        }
        usort($lines, fn (BalanceReasonablenessLine $a, BalanceReasonablenessLine $b): int => strcmp($a->account, $b->account));

        return $lines;
    }

    /**
     * The accounts of the given length in the old chart (`cuentas`), in the
     * order the legacy query listed them. An entity without that table gets
     * none, as the failed legacy query gave.
     *
     * @return list<string>
     */
    private function chartAccounts(int $digits): array
    {
        try {
            $rows = Query::select(
                $this->entity,
                "SELECT DISTINCT cuenta, tipo, naturaleza FROM cuentas
                  WHERE estado = 'S' AND LENGTH(cuenta) = {$digits} AND LEFT(cuenta, {$digits}) >= ? AND LEFT(cuenta, {$digits}) <= ?
                  GROUP BY cuenta, tipo ORDER BY cuenta",
                [self::ACCOUNT_FROM, self::ACCOUNT_TO],
            );
        } catch (RuntimeException) {
            return [];
        }

        return array_map(fn (array $row): string => (string) $row['cuenta'], $rows);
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
     * Each NICSP account's name and nature, by lookupKey(): the name of its
     * last row, as existecuentanicsp() (funciones.inc) took it, and the
     * nature of its first, as the legacy screen read it.
     *
     * @return array<string, array{name: string, nature: string}>
     */
    private function chartOfAccounts(): array
    {
        $accounts = [];
        foreach (Query::select($this->entity, 'SELECT cuenta, nombre, naturaleza FROM cuentasnicsp') as $row) {
            $key = self::lookupKey((string) $row['cuenta']);
            $accounts[$key] = [
                'name' => (string) $row['nombre'],
                'nature' => $accounts[$key]['nature'] ?? (string) $row['naturaleza'],
            ];
        }

        return $accounts;
    }

    /**
     * The `cuentasaldos` closing balance of each account, by lookupKey(), as
     * the legacy screen looked it up for the Excel: with a blank quarter and
     * fiscal year, which the database reads as 0.
     *
     * @return array<string, string>
     */
    private function chipBalances(): array
    {
        $balances = [];
        foreach (Query::select($this->entity, "SELECT cuenta, saldofinal FROM cuentasaldos WHERE trimestre = '' AND vigencia = ''") as $row) {
            $balances[self::lookupKey((string) $row['cuenta'])] ??= (string) $row['saldofinal'];
        }

        return $balances;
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

    /**
     * The value MariaDB reads from '…' with this text pasted between the
     * quotes, as the legacy insert did; null when a quote ends the string
     * early, so the insert failed and the row was lost.
     */
    public static function sqlStringValue(string $text): ?string
    {
        $value = '';
        $length = strlen($text);
        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];
            if ($char === '\\') {
                if ($i + 1 === $length) {
                    return null;
                }
                $next = $text[++$i];
                $value .= match ($next) {
                    '0' => "\0",
                    'b' => "\x08",
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    'Z' => "\x1A",
                    '%', '_' => '\\'.$next,
                    default => $next,
                };

                continue;
            }
            if ($char === "'") {
                if ($i + 1 < $length && $text[$i + 1] === "'") {
                    $value .= "'";
                    $i++;

                    continue;
                }

                return null;
            }
            $value .= $char;
        }

        return $value;
    }
}
