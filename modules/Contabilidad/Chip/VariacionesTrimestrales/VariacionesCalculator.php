<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\VariacionesTrimestrales;

use App\LegacyNumber;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\CentrosAjenos;
use Modules\Contabilidad\Chip\FiltroMovimientos;
use Modules\Contabilidad\Chip\LectorMovimientos;
use Modules\Contabilidad\Chip\PlanCuentas;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\RedContable;
use Modules\Contabilidad\Chip\Saldos;
use Modules\Contabilidad\Chip\SaldosCargados;
use Modules\Contabilidad\Chip\TipoApertura;

/**
 * CGN2016_01 Variaciones trimestrales significativas: the closing balance of
 * each account in a CHIP period against the CHIP balance loaded for the same
 * quarter a year before. Replaces the calculation of cont-var_trimestral.php,
 * quirks included:
 *
 * - the previous year's balance on screen is the loaded `cuentasaldos` one;
 *   what the vouchers of that year add up only decides which accounts show;
 * - the opening vouchers count in both years whatever their date;
 * - classes 2 to 4 show without sign and 310902 with its sign turned;
 * - an account missing from the chart that moved in only one of the two years
 *   does not show (its parents do add it): the legacy insert of its row failed.
 */
final readonly class VariacionesCalculator
{
    private const array PERIOD_EXCLUDED = [7, 102, 100, 101, 103, 104, 13, 19];

    private const array HISTORY_EXCLUDED = [100, 101, 103, 102, 104, 7, 19];

    private const string SIGN_TURNED_ACCOUNT = '310902';

    /** Above this percentage, either way, the variation is significant. */
    private const int SIGNIFICANT = 15;

    private LectorMovimientos $reader;

    public function __construct(private Connection $db, RedContable $network)
    {
        $this->reader = new LectorMovimientos($network);
    }

    public function calculate(RangoChip $range): VariacionesResult
    {
        $plan = new PlanCuentas($this->db);
        $digits = $plan->detailDigits();
        $foreignCentres = CentrosAjenos::of($this->db);
        $openingType = TipoApertura::of($this->db);

        $balances = new Saldos(['previous', 'current']);
        /* The columns each account got: the chart's accounts start with both. */
        $filled = [];
        foreach ($plan->nicspAccounts($digits) as $account) {
            $balances->seed($account);
            $filled[$account] = ['previous' => true, 'current' => true];
        }

        $previousYear = $range->previousYear();
        foreach ([['current', $range, $range->to()], ['previous', $previousYear, $previousYear->lastDay()]] as [$column, $year, $end]) {
            /* Unlike the other reports, the movements of the period keep the lines without cost centre. */
            $period = new FiltroMovimientos(excludedTypes: self::PERIOD_EXCLUDED, from: $year->from(), to: $end, withCostCenter: false);
            $opening = new FiltroMovimientos(excludedTypes: [19], type: $openingType, excludedCostCenters: $foreignCentres);
            $queries = [$period, $opening];
            if ($year->hasHistory()) {
                $queries[] = new FiltroMovimientos(excludedTypes: self::HISTORY_EXCLUDED, from: RangoChip::HISTORY_FROM, to: $year->dayBefore(), excludedCostCenters: $foreignCentres, withAccount: true);
            }
            foreach ($queries as $query) {
                foreach ($this->reader->read($digits, $query) as $row) {
                    $balances->add($row['account'], $column, $row['balance']);
                    $filled[$row['account']][$column] = true;
                }
            }
        }
        $parentLengths = $plan->parentLengths();
        $balances->rollUp($parentLengths);
        /* The roll-up fills both columns of the accounts as long as a level. */
        $lost = [];
        foreach ($filled as $account => $columns) {
            if (count($columns) < 2 && ! in_array(strlen((string) $account), $parentLengths, true)) {
                $lost[$account] = true;
            }
        }

        return $this->result($balances, $plan, $range, $digits, $lost);
    }

    /**
     * @param  array<array-key, true>  $lost  accounts whose legacy row was never inserted
     */
    private function result(Saldos $balances, PlanCuentas $plan, RangoChip $range, int $digits, array $lost): VariacionesResult
    {
        /* The period's number, not the quarter before: the same quarter of the year before. */
        $loaded = (new SaldosCargados($this->db))->balances($range->period->id, $range->year - 1);

        $rows = [];
        foreach ($balances->rows() as ['account' => $account, 'amounts' => $amounts]) {
            if (($amounts['previous'] == 0 && $amounts['current'] == 0) || isset($lost[$account])) {
                continue;
            }
            $name = $plan->storedName($account);
            if ($name !== null) {
                $rows[] = [$account, $name, PlanCuentas::storedAmount($amounts['current'])];
            }
        }
        usort($rows, static fn (array $a, array $b): int => strcmp($a[0], $b[0]));

        $lines = [];
        $totalPrevious = 0;
        $totalCurrent = 0;
        foreach ($rows as [$account, $name, $current]) {
            if ($account === self::SIGN_TURNED_ACCOUNT) {
                $current *= -1;
            } elseif (in_array($account[0] ?? '', ['2', '3', '4'], true)) {
                $current = abs($current);
            }
            $previous = LegacyNumber::of($loaded[PlanCuentas::key($account)] ?? null);
            $variation = $current - $previous;
            /* A zero previous balance: PHP 7 gave INF or NAN, PHP 8 stopped the page. */
            $percentage = LegacyNumber::divide($variation, $previous) * 100;
            $isDetail = strlen($account) === $digits;
            if ($isDetail) {
                $totalPrevious += $previous;
                $totalCurrent += $current;
            }
            $lines[] = new VariacionLine(
                account: $account,
                name: $name,
                previous: (float) $previous,
                current: (float) $current,
                variation: (float) $variation,
                percentage: is_finite($percentage) ? (float) $percentage : null,
                isSignificant: abs($percentage) > self::SIGNIFICANT,
                isDetail: $isDetail,
            );
        }

        return new VariacionesResult($lines, (float) $totalPrevious, (float) $totalCurrent);
    }
}
