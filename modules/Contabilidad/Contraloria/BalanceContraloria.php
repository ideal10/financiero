<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria;

use App\Query;
use Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator;
use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\BalancePrueba\SaldoCuenta;
use Modules\Contabilidad\BalancePrueba\Valor;
use mysqli;

/**
 * The trial balance of the reports for the Contraloria, as
 * cont-formatof01-agr-reg.php and cont-formatof01_balanceprueba.php computed
 * it. It is not the Balance de prueba NICSP (BalancePruebaCalculator): another
 * chart of accounts, other voucher types, no cost center or reversal filters
 * and no row hidden for being outside the chart, so only the result and the
 * way amounts are kept are shared.
 *
 * Quirks kept on purpose:
 * - the opening balance is every voucher 102, whatever its date, plus the
 *   movements from 2018-01-01 to the day before the period;
 * - the account range is compared as text with the account cut to the report's
 *   level, so "1" to "2" leaves out every account under 2;
 * - an account posted above the report's level is added into itself and counts
 *   twice;
 * - amounts computed in PHP are kept to 14 significant digits;
 * - account names are cut to 100 characters;
 * - only lines with a debit or a credit above zero count, and a voucher number
 *   with two active headers counts twice.
 *
 * The entity's own tables (levels, chart, names, cost centers) are read from
 * $entity; the vouchers from each ledger, added up.
 */
final readonly class BalanceContraloria
{
    private const int NAME_LENGTH = 100;

    public function __construct(private mysqli $entity)
    {
    }

    /**
     * @param  int  $level  `nivelesctas.id_nivel` of the report's accounts
     * @param  list<mysqli>  $ledgers  the databases whose vouchers are added up
     * @param  bool  $withoutCommas  whether names lose their commas, as the F01 did
     */
    public function calculate(
        ReglasBalance $rules,
        int $level,
        string $dateFrom,
        string $dateTo,
        string $accountFrom,
        string $accountTo,
        array $ledgers,
        bool $withoutCommas = false,
    ): BalancePruebaResult {
        $digitsByPosition = array_values((new BalancePruebaCalculator($this->entity))->levels());
        $digits = $digitsByPosition[$level - 1] ?? throw new InvalidContraloria('La entidad no tiene configurados los niveles de las cuentas.');

        /** @var array<array-key, SaldoCuenta> $balances */
        $balances = [];
        foreach (Query::select(
            $this->entity,
            "SELECT cuenta FROM cuentas WHERE estado = 'S' AND LENGTH(cuenta) = ? AND LEFT(cuenta, ?) >= ? AND LEFT(cuenta, ?) <= ? GROUP BY cuenta, tipo ORDER BY cuenta",
            [$digits, $digits, $accountFrom, $digits, $accountTo],
        ) as $row) {
            $balances[(string) $row['cuenta']] = SaldoCuenta::zero((string) $row['cuenta']);
        }

        $account = "SUBSTR(comprobante_det.cuenta, 1, {$digits})";
        $from = "FROM comprobante_det
                INNER JOIN comprobante_cab ON comprobante_cab.tipo_comp = comprobante_det.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                WHERE comprobante_cab.estado = 1
                  AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                  AND {$account} >= ? AND {$account} <= ?";
        $range = [$accountFrom, $accountTo];
        $group = "GROUP BY {$account} ORDER BY comprobante_det.cuenta";
        $excluded = static fn (array $types): string => 'AND comprobante_det.tipo_comp NOT IN ('.implode(', ', $types).')';
        $otherEntities = $rules->excludeOtherEntities ? array_map(
            static fn (array $row): string => (string) $row['id_cc'],
            Query::select($this->entity, "SELECT id_cc FROM centrocosto WHERE entidad = 'N'"),
        ) : [];
        $ownCostCenters = implode(' ', array_fill(0, count($otherEntities), 'AND comprobante_det.centrocosto <> ?'));

        $period = [
            "SELECT {$account} AS cuenta, SUM(comprobante_det.valdebito) AS debito, SUM(comprobante_det.valcredito) AS credito
             {$from} AND comprobante_cab.fecha BETWEEN ? AND ? {$excluded($rules->periodExcluded)} {$group}",
            [...$range, $dateFrom, $dateTo],
        ];
        $opening = [
            "SELECT {$account} AS cuenta, SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS saldo
             {$from} AND comprobante_det.tipo_comp = 102 {$ownCostCenters} {$group}",
            [...$range, ...$otherEntities],
        ];
        $dayBefore = date('Y-m-d', (int) strtotime($dateFrom.' -1 day'));
        $prior = $dayBefore >= BalancePruebaCalculator::LEDGER_START ? [
            "SELECT {$account} AS cuenta, SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS saldo
             {$from} AND comprobante_cab.fecha BETWEEN ? AND ? {$excluded($rules->priorExcluded)} {$ownCostCenters} {$group}",
            [...$range, BalancePruebaCalculator::LEDGER_START, $dayBefore, ...$otherEntities],
        ] : null;

        $summed = ! $rules->amountsAsRead;
        foreach ($ledgers as $ledger) {
            foreach (Query::select($ledger, ...$period) as $row) {
                $balance = $balances[(string) $row['cuenta']] ??= new SaldoCuenta((string) $row['cuenta']);
                $balance->debits = $balance->debits->add((float) $row['debito'], $summed);
                $balance->credits = $balance->credits->add((float) $row['credito'], $summed);
            }
        }

        $openingRows = [];
        foreach ($ledgers as $ledger) {
            $openingRows = [...$openingRows, ...($rows = Query::select($ledger, ...$opening))];
            $this->addToOpening($balances, $rows, $summed);
        }

        $priorRows = [];
        foreach ($prior === null ? [] : $ledgers as $ledger) {
            $priorRows = [...$priorRows, ...($rows = Query::select($ledger, ...$prior))];
            $this->addToOpening($balances, $rows, true);
        }
        if ($rules->repeatLastQuery) {
            $this->addToOpening($balances, $prior === null ? $openingRows : $priorRows, true);
        }

        $this->rollUp($balances, array_slice($digitsByPosition, 0, $level - 1));

        return $this->result($balances, $digits, $withoutCommas);
    }

    /**
     * @param  array<array-key, SaldoCuenta>  $balances
     * @param  list<array<string, mixed>>  $rows
     */
    private function addToOpening(array &$balances, array $rows, bool $summed): void
    {
        foreach ($rows as $row) {
            $balance = $balances[(string) $row['cuenta']] ??= new SaldoCuenta((string) $row['cuenta']);
            $balance->opening = $balance->opening->add((float) $row['saldo'], $summed);
        }
    }

    /**
     * Adds every account at least as long as each level above the report's
     * into the account of that level, one level at a time.
     *
     * @param  array<array-key, SaldoCuenta>  $balances
     * @param  list<int>  $parentDigits
     */
    private function rollUp(array &$balances, array $parentDigits): void
    {
        foreach ($parentDigits as $length) {
            foreach (array_keys($balances) as $key) {
                $child = $balances[$key];
                if (strlen($child->code) < $length) {
                    continue;
                }
                $parentCode = substr($child->code, 0, $length);
                $parent = $balances[$parentCode] ??= SaldoCuenta::zero($parentCode);
                [$opening, $debits, $credits] = [$child->opening->value(), $child->debits->value(), $child->credits->value()];
                $parent->opening = $parent->opening->add($opening, true);
                $parent->debits = $parent->debits->add($debits, true);
                $parent->credits = $parent->credits->add($credits, true);
            }
        }
    }

    /**
     * @param  array<array-key, SaldoCuenta>  $balances
     */
    private function result(array $balances, int $digits, bool $withoutCommas): BalancePruebaResult
    {
        $balances = array_values(array_filter($balances, static fn (SaldoCuenta $balance): bool => $balance->opening->value() != 0
            || $balance->debits->value() != 0
            || $balance->credits->value() != 0));
        usort($balances, static fn (SaldoCuenta $a, SaldoCuenta $b): int => strcmp($a->code, $b->code));
        $names = (new NombresCuentas($this->entity))->of(array_map(static fn (SaldoCuenta $balance): string => $balance->code, $balances));

        $lines = [];
        $totals = [0.0, 0.0, 0.0, 0.0];
        foreach ($balances as $balance) {
            $name = $names[$balance->code] ?? '';
            $line = new BalancePruebaLine(
                $balance->code,
                mb_substr($withoutCommas ? str_replace(',', '', $name) : $name, 0, self::NAME_LENGTH),
                $balance->opening->stored(),
                $balance->debits->stored(),
                $balance->credits->stored(),
                Valor::computed($balance->opening->value() + $balance->debits->value() - $balance->credits->value())->stored(),
                true,
            );
            $lines[] = $line;
            if (strlen($line->accountCode) === $digits) {
                $totals[0] += $line->openingBalance;
                $totals[1] += $line->debits;
                $totals[2] += $line->credits;
                $totals[3] += $line->closingBalance;
            }
        }

        return new BalancePruebaResult($lines, $digits, ...$totals);
    }
}
