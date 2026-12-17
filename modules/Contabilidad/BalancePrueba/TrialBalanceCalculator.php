<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

use App\Database\ParallelSelect;
use App\Query;
use Closure;
use mysqli;

/**
 * Computes the trial balance (balance de prueba) exactly as the legacy
 * cont-balancepruebanicsp.php did, including its known quirks, which are
 * kept on purpose until accounting decides on them (see
 * docs/es/balance-prueba.md):
 *
 * - the opening balance is every opening voucher (type 102, or 7 when the
 *   entity has no type 102), whatever its date, plus the movements from
 *   2018-01-01 to the day before the period;
 * - the cost centers of other entities (`centrocosto.entidad = 'N'`) are
 *   left out of the opening balance but not of the period's movements;
 * - Sin reversión leaves the reversed documents out of the period's
 *   movements only;
 * - only lines with a debit or a credit above zero count;
 * - an account outside the active chart of accounts at the report's level
 *   is shown only when it has both an opening balance and movements in the
 *   period (otherwise the legacy temporary table refused its row), though
 *   its amounts always add up into its parents;
 * - amounts the legacy screen computed in PHP are kept to 14 significant
 *   digits (PHP's default precision, with which it wrote them to its
 *   temporary table), which can move a half cent;
 * - account names are cut to 100 characters (the legacy temporary table).
 *
 * The entity's own tables (levels, account names, cost centers, reversals,
 * voucher types) are read from $entity; the vouchers are read from each of
 * the $ledgers given to calculate() and added up. Given a way to open
 * connections, the queries of every ledger run side by side
 * (ParallelSelect). The movements before the period, which go back to 2018
 * and take most of the time, stay one query: added up a year at a time,
 * their sums come out in another order and move the half cents.
 */
final class TrialBalanceCalculator
{
    /** The movements before this day never count (a fixed date in the legacy screen). */
    public const string LEDGER_START = '2018-01-01';

    /** The legacy temporary table kept account names in a VARCHAR(100). */
    private const int NAME_LENGTH = 100;

    /** Voucher types that never count as movements. */
    private const string EXCLUDED_TYPES = 'comprobante_det.tipo_comp NOT IN (7, 100, 101, 102, 103, 104)';

    public function __construct(private readonly mysqli $entity)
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
        $levels = [];
        foreach (Query::select($this->entity, "SELECT id_nivel, posiciones FROM nivelesctas WHERE estado = 'S' ORDER BY id_nivel") as $row) {
            $levels[(int) $row['id_nivel']] = (int) $row['posiciones'];
        }

        return $levels;
    }

    /**
     * @param  list<mysqli|Closure(): mysqli>  $ledgers  the databases whose vouchers are added up:
     *                                                   a connection, queried one query after
     *                                                   another, or a function opening a new
     *                                                   connection, queried side by side
     * @param  bool  $aggregate  whether this is the aggregate of the network
     *                           (Agregado), which the legacy screen added up
     *                           instead of taking each amount as read
     */
    public function calculate(TrialBalanceCriteria $criteria, array $ledgers, bool $aggregate = false): TrialBalanceResult
    {
        $digitsByPosition = array_values($this->levels());
        $digits = $digitsByPosition[$criteria->level - 1] ?? 1;
        [$accountFrom, $accountTo] = $criteria->accountRange();

        /** @var array<array-key, AccountBalance> $balances */
        $balances = [];
        foreach (Query::select(
            $this->entity,
            "SELECT cuenta FROM cuentasnicsp WHERE estado = 'S' AND LENGTH(cuenta) = ? AND LEFT(cuenta, ?) >= ? AND LEFT(cuenta, ?) <= ? ORDER BY cuenta",
            [$digits, $digits, $accountFrom, $digits, $accountTo],
        ) as $row) {
            $balances[(string) $row['cuenta']] = AccountBalance::zero((string) $row['cuenta']);
        }

        $account = "SUBSTR(comprobante_det.cuenta, 1, {$digits})";
        $range = "AND {$account} >= ? AND {$account} <= ?";
        [$costCenterFilter, $costCenters] = $this->costCenterFilter($criteria->costCenters);
        [$otherEntitiesFilter, $otherEntities] = $this->otherEntitiesFilter();
        [$reversalFilter, $reversals] = $this->reversalFilter($criteria);
        $closingFilter = $criteria->includeClosing ? '' : 'AND comprobante_det.tipo_comp <> 13';

        $periodSql = "SELECT {$account} AS cuenta, SUM(comprobante_det.valdebito) AS debito, SUM(comprobante_det.valcredito) AS credito
                        FROM comprobante_det
                       INNER JOIN comprobante_cab ON comprobante_cab.tipo_comp = comprobante_det.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                       WHERE comprobante_cab.estado = 1
                         AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                         AND comprobante_cab.fecha BETWEEN ? AND ?
                         AND ".self::EXCLUDED_TYPES." AND comprobante_det.tipo_comp <> 19 {$closingFilter}
                         {$range} {$costCenterFilter} {$reversalFilter}
                       GROUP BY {$account}";
        $periodParameters = [$criteria->dateFrom, $criteria->dateTo, $accountFrom, $accountTo, ...$costCenters, ...$reversals];

        $openingSql = "SELECT {$account} AS cuenta, SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS saldo
                         FROM comprobante_det
                        INNER JOIN comprobante_cab ON comprobante_cab.tipo_comp = comprobante_det.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                        WHERE comprobante_cab.estado = 1
                          AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                          AND comprobante_det.tipo_comp = ?
                          {$range} {$costCenterFilter} AND comprobante_det.tipo_comp <> 19 {$otherEntitiesFilter}
                        GROUP BY {$account}";
        $openingParameters = [$this->openingVoucherType(), $accountFrom, $accountTo, ...$costCenters, ...$otherEntities];

        $priorSql = "SELECT {$account} AS cuenta, SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS saldo
                       FROM comprobante_det
                      INNER JOIN comprobante_cab ON comprobante_cab.tipo_comp = comprobante_det.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                      WHERE comprobante_cab.estado = 1
                        AND ".self::EXCLUDED_TYPES."
                        AND comprobante_det.cuenta <> ''
                        AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                        AND comprobante_det.tipo_comp <> 19 {$otherEntitiesFilter}
                        AND comprobante_cab.fecha BETWEEN ? AND ?
                        {$range} {$costCenterFilter}
                      GROUP BY {$account}";
        $priorQueries = $criteria->dayBefore() >= self::LEDGER_START
            ? [[$priorSql, [...$otherEntities, self::LEDGER_START, $criteria->dayBefore(), $accountFrom, $accountTo, ...$costCenters]]]
            : [];

        $rowsByLedger = $this->select($ledgers, [[$periodSql, $periodParameters], [$openingSql, $openingParameters], ...$priorQueries]);

        foreach ($rowsByLedger as $rows) {
            foreach ($rows[0] as $row) {
                $balance = $balances[(string) $row['cuenta']] ??= new AccountBalance((string) $row['cuenta']);
                $balance->debits = $balance->debits->add((float) $row['debito'], $aggregate);
                $balance->credits = $balance->credits->add((float) $row['credito'], $aggregate);
            }
        }
        foreach ($rowsByLedger as $rows) {
            foreach ($rows[1] as $row) {
                $balance = $balances[(string) $row['cuenta']] ??= new AccountBalance((string) $row['cuenta']);
                $balance->opening = $balance->opening->add((float) $row['saldo'], $aggregate);
            }
        }
        foreach ($rowsByLedger as $rows) {
            foreach ($rows[2] ?? [] as $row) {
                $balance = $balances[(string) $row['cuenta']] ??= new AccountBalance((string) $row['cuenta']);
                $balance->opening = $balance->opening->add((float) $row['saldo'], true);
            }
        }

        $balances = $this->rollUp($balances, array_slice($digitsByPosition, 0, max(0, $criteria->level - 1)));

        return $this->result($balances, $digits);
    }

    /**
     * Runs every query on every ledger: one after another on a connection,
     * side by side, all ledgers at once, when the ledger opens its own.
     *
     * @param  list<mysqli|Closure(): mysqli>  $ledgers
     * @param  list<array{0: string, 1: list<scalar>}>  $queries
     * @return list<list<list<array<string, mixed>>>> by ledger, then by query, the rows
     */
    private function select(array $ledgers, array $queries): array
    {
        $rows = array_fill(0, count($ledgers), array_fill(0, count($queries), []));
        $parallel = [];
        $slots = [];
        foreach (array_values($ledgers) as $ledgerIndex => $ledger) {
            foreach (array_values($queries) as $queryIndex => [$sql, $parameters]) {
                if ($ledger instanceof mysqli) {
                    $rows[$ledgerIndex][$queryIndex] = Query::select($ledger, $sql, $parameters);
                } else {
                    $parallel[] = ['connect' => $ledger, 'sql' => $sql, 'parameters' => $parameters];
                    $slots[] = [$ledgerIndex, $queryIndex];
                }
            }
        }

        foreach (ParallelSelect::run($parallel) as $index => $result) {
            [$ledgerIndex, $queryIndex] = $slots[$index];
            $rows[$ledgerIndex][$queryIndex] = $result;
        }

        return $rows;
    }

    /**
     * Adds every account into its parents at the levels above the report's,
     * one level at a time, as the legacy screen did (each pass sees the
     * accounts that existed when it started).
     *
     * @param  array<array-key, AccountBalance>  $balances
     * @param  list<int>  $parentDigits
     * @return array<array-key, AccountBalance>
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
                $parent = $balances[$parentCode] ??= AccountBalance::zero($parentCode);
                [$opening, $debits, $credits] = [$child->opening->value(), $child->debits->value(), $child->credits->value()];
                $parent->opening = $parent->opening->add($opening, true);
                $parent->debits = $parent->debits->add($debits, true);
                $parent->credits = $parent->credits->add($credits, true);
            }
        }

        return $balances;
    }

    /**
     * @param  array<array-key, AccountBalance>  $balances
     */
    private function result(array $balances, int $digits): TrialBalanceResult
    {
        $balances = array_filter($balances, fn (AccountBalance $balance): bool => $balance->isShown());
        $accounts = $this->accounts(array_map(fn (AccountBalance $balance): string => $balance->code, array_values($balances)));

        $lines = [];
        foreach ($balances as $balance) {
            $lines[] = new TrialBalanceLine(
                $balance->code,
                mb_substr($accounts[$balance->code]['name'] ?? '', 0, self::NAME_LENGTH),
                $balance->opening->stored(),
                $balance->debits->stored(),
                $balance->credits->stored(),
                Amount::computed($balance->opening->value() + $balance->debits->value() - $balance->credits->value())->stored(),
                $accounts[$balance->code]['auxiliary'] ?? false,
            );
        }
        usort($lines, fn (TrialBalanceLine $a, TrialBalanceLine $b): int => strcmp($a->accountCode, $b->accountCode));

        $totals = [0.0, 0.0, 0.0, 0.0];
        foreach ($lines as $line) {
            if (strlen($line->accountCode) === $digits) {
                $totals[0] += $line->openingBalance;
                $totals[1] += $line->debits;
                $totals[2] += $line->credits;
                $totals[3] += $line->closingBalance;
            }
        }

        return new TrialBalanceResult($lines, $digits, ...$totals);
    }

    /**
     * The opening vouchers' type: 102 when the entity has it, 7 otherwise.
     */
    private function openingVoucherType(): int
    {
        return Query::select($this->entity, 'SELECT codigo FROM tipo_comprobante WHERE codigo = 102') === [] ? 7 : 102;
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, array{name: string, auxiliary: bool}>
     */
    private function accounts(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        $accounts = [];
        foreach (array_chunk($codes, 500) as $chunk) {
            $rows = Query::select(
                $this->entity,
                'SELECT cuenta, nombre, tipo FROM cuentasnicsp WHERE cuenta IN ('.implode(', ', array_fill(0, count($chunk), '?')).')',
                $chunk,
            );
            foreach ($rows as $row) {
                $accounts[(string) $row['cuenta']] = [
                    'name' => (string) $row['nombre'],
                    'auxiliary' => strcasecmp(trim((string) $row['tipo']), 'Auxiliar') === 0,
                ];
            }
        }

        return $accounts;
    }

    /**
     * The chosen cost centers, matched with LIKE as the legacy screen did.
     *
     * @param  list<string>  $costCenters
     * @return array{0: string, 1: list<string>}
     */
    private function costCenterFilter(array $costCenters): array
    {
        $costCenters = array_values(array_filter($costCenters, fn (string $costCenter): bool => $costCenter !== ''));
        if ($costCenters === []) {
            return ['', []];
        }

        return ['AND ('.implode(' OR ', array_fill(0, count($costCenters), 'comprobante_det.centrocosto LIKE ?')).')', $costCenters];
    }

    /**
     * The cost centers of other entities, left out of the opening balance.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function otherEntitiesFilter(): array
    {
        $codes = array_map(
            fn (array $row): string => (string) $row['id_cc'],
            Query::select($this->entity, "SELECT id_cc FROM centrocosto WHERE entidad = 'N'"),
        );

        return [implode(' ', array_fill(0, count($codes), 'AND comprobante_det.centrocosto <> ?')), $codes];
    }

    /**
     * The documents reversed in the period (a reversal is its document's
     * type plus 2000) and their reversals, as `comprobante_det.id_comp`
     * keeps them ("type number").
     *
     * @return array{0: string, 1: list<string>}
     */
    private function reversalFilter(TrialBalanceCriteria $criteria): array
    {
        if (! $criteria->withoutReversals) {
            return ['', []];
        }

        $documents = [];
        foreach (Query::select(
            $this->entity,
            "SELECT tipo_comp, numerotipo FROM comprobante_cab WHERE tipo_comp > 2000 AND fecha BETWEEN ? AND ? AND estado = '1' ORDER BY tipo_comp, numerotipo",
            [$criteria->dateFrom, $criteria->dateTo],
        ) as $row) {
            $documents[] = "{$row['tipo_comp']} {$row['numerotipo']}";
            $documents[] = ((int) $row['tipo_comp'] - 2000).' '.$row['numerotipo'];
        }

        return $documents === []
            ? ['', []]
            : ['AND comprobante_det.id_comp NOT IN ('.implode(', ', array_fill(0, count($documents), '?')).')', $documents];
    }
}
