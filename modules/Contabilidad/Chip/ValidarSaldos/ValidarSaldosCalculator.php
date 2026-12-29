<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\ValidarSaldos;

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

/**
 * Validar saldos: the opening balance of each account in a CHIP period against
 * the CHIP closing balance loaded for the quarter before (`cuentasaldos`).
 * Replaces the calculation of cont-validarsaldos.php, quirks included (see
 * docs/es/contabilidad/chip-informes.md):
 *
 * - the rows are the accounts of the loaded quarter and those with vouchers;
 *   there is no zero filter, and the empty account of the legacy array shows;
 * - the loaded codes end in a space, so the legacy database grouped them with
 *   the vouchers' account, and its length (6 or 7) is what says it is a detail;
 * - the opening is every opening voucher (type 102) plus, from 2018, the
 *   movements before the period, without the centres of other entities, which
 *   the movements of the period do include.
 */
final readonly class ValidarSaldosCalculator
{
    private const array PERIOD_EXCLUDED = [7, 102, 100, 101, 103, 104, 19, 13];

    private const array HISTORY_EXCLUDED = [100, 101, 103, 102, 104, 19, 7];

    private LectorMovimientos $reader;

    public function __construct(private Connection $db, RedContable $network)
    {
        $this->reader = new LectorMovimientos($network);
    }

    public function calculate(RangoChip $range): ValidarSaldosResult
    {
        $plan = new PlanCuentas($this->db);
        $digits = $plan->detailDigits();
        $previous = $range->previousQuarter();
        $loaded = new SaldosCargados($this->db);
        $foreignCentres = CentrosAjenos::of($this->db);

        $balances = new Saldos(['opening', 'debits', 'credits']);
        $balances->seedEmptyRow();
        foreach ($loaded->accounts($previous['quarter'], $previous['year']) as $account) {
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

        return $this->result($balances, $plan, $loaded->balances($previous['quarter'], $previous['year']), $digits, $previous);
    }

    /**
     * The rows of the legacy temporary table grouped by account, as
     * `GROUP BY cuenta` did: the first one gives the code and name.
     *
     * @param  array<string, string>  $loaded  by PlanCuentas::key()
     * @param  array{quarter: int, year: int}  $previous
     */
    private function result(Saldos $balances, PlanCuentas $plan, array $loaded, int $digits, array $previous): ValidarSaldosResult
    {
        $groups = [];
        foreach ($balances->rows() as ['account' => $account, 'amounts' => $amounts]) {
            $name = $plan->storedName($account);
            if ($name === null) {
                continue;
            }
            $key = PlanCuentas::key($account);
            $groups[$key] ??= ['account' => $account, 'name' => $name, 'opening' => 0.0, 'closing' => 0.0];
            $groups[$key]['opening'] += PlanCuentas::storedAmount($amounts['opening']);
            $groups[$key]['closing'] += PlanCuentas::storedAmount($amounts['opening'] + $amounts['debits'] - $amounts['credits']);
        }
        uksort($groups, static fn (int|string $a, int|string $b): int => strcmp((string) $a, (string) $b));

        $lines = [];
        $totalOpening = 0.0;
        foreach ($groups as $key => $group) {
            $account = $group['account'];
            $length = strlen($account);
            $isDetail = $length === 6 || $length === 7;
            if ($length === $digits || $length === 7) {
                $totalOpening += $group['opening'];
            }
            $raw = $loaded[$key] ?? '';
            $opening = round($group['opening'], 2);
            $chip = round((float) $raw, 2);
            $differs = $isDetail && $opening != $chip;
            $difference = 0.0;
            if ($differs) {
                $difference = ($opening < 0 && $chip > 0) || ($opening > 0 && $chip < 0) ? $opening + $chip : $opening - $chip;
            }
            $sign = $plan->sign($account);

            $lines[] = new ValidarSaldosLine(
                account: $account,
                name: $group['name'],
                opening: $group['opening'],
                chip: (float) (abs(LegacyNumber::of($raw)) * $sign),
                difference: (float) ($difference * $sign),
                isDetail: $isDetail,
                differs: $differs,
            );
        }

        return new ValidarSaldosResult($lines, $totalOpening, $previous['quarter'], $previous['year']);
    }
}
