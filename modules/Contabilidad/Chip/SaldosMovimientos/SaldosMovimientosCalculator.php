<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\SaldosMovimientos;

use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\CentrosAjenos;
use Modules\Contabilidad\Chip\FiltroMovimientos;
use Modules\Contabilidad\Chip\LectorMovimientos;
use Modules\Contabilidad\Chip\PlanCuentas;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\RedContable;
use Modules\Contabilidad\Chip\Saldos;

/**
 * The balance of CGN2005_001 Saldos y movimientos: opening balance, debits,
 * credits and closing balance of each account in a CHIP period, adding up the
 * network's consolidation. Replaces the "Generar" step of
 * cont-consolidarbalances.php, quirks included: the movements of the period
 * keep the voucher types 19 and 104 and the centres of other entities, the
 * opening is every type 102 voucher and the history does not leave out type 13.
 */
final readonly class SaldosMovimientosCalculator
{
    private const array PERIOD_EXCLUDED = [7, 100, 102, 101, 103, 13];

    private const array HISTORY_EXCLUDED = [100, 101, 103, 104, 102, 7];

    private LectorMovimientos $reader;

    public function __construct(private Connection $db, RedContable $network)
    {
        $this->reader = new LectorMovimientos($network);
    }

    public function calculate(RangoChip $range): SaldosMovimientosResult
    {
        $plan = new PlanCuentas($this->db);
        $digits = $plan->detailDigits();
        $foreignCentres = CentrosAjenos::of($this->db);

        $balances = new Saldos(['opening', 'debits', 'credits']);
        foreach ($plan->oldChartAccounts($digits) as $account) {
            $balances->seed($account);
        }

        foreach ($this->reader->read($digits, new FiltroMovimientos(excludedTypes: self::PERIOD_EXCLUDED, from: $range->from(), to: $range->to())) as $row) {
            $balances->add($row['account'], 'debits', $row['debits']);
            $balances->add($row['account'], 'credits', $row['credits']);
        }
        foreach ($this->reader->read($digits, new FiltroMovimientos(type: '102', excludedCostCenters: $foreignCentres)) as $row) {
            $balances->add($row['account'], 'opening', $row['balance']);
        }
        if ($range->hasHistory()) {
            $history = new FiltroMovimientos(excludedTypes: self::HISTORY_EXCLUDED, from: RangoChip::HISTORY_FROM, to: $range->dayBefore(), excludedCostCenters: $foreignCentres);
            foreach ($this->reader->read($digits, $history) as $row) {
                $balances->add($row['account'], 'opening', $row['balance']);
            }
        }
        $balances->rollUp($plan->parentLengths());

        $lines = [];
        foreach ($balances->rows() as ['account' => $account, 'amounts' => $amounts]) {
            $opening = round($amounts['opening'], 2);
            $debits = round($amounts['debits'], 2);
            $credits = round($amounts['credits'], 2);
            if ($opening == 0 && $debits == 0 && $credits == 0) {
                continue;
            }
            $name = $plan->storedName($account);
            if ($name === null) {
                continue;
            }
            $lines[] = new SaldosMovimientosLine(
                $account,
                $name,
                PlanCuentas::storedAmount($opening),
                PlanCuentas::storedAmount($debits),
                PlanCuentas::storedAmount($credits),
                PlanCuentas::storedAmount(round($opening + $debits - $credits, 2)),
            );
        }
        usort($lines, static fn (SaldosMovimientosLine $a, SaldosMovimientosLine $b): int => strcmp($a->account, $b->account));

        return SaldosMovimientosResult::of($lines, $digits);
    }
}
