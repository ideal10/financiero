<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\Razonabilidad;

use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\FiltroMovimientos;
use Modules\Contabilidad\Chip\LectorMovimientos;
use Modules\Contabilidad\Chip\PlanCuentas;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\RedContable;
use Modules\Contabilidad\Chip\Saldos;
use Modules\Contabilidad\Chip\SaldosCargados;
use Modules\Contabilidad\Chip\TipoApertura;

/**
 * Razonabilidad del saldo: the closing balance of each account in a CHIP
 * period and whether it goes against the account's nature. Replaces the
 * calculation of cont-razonabilidadsaldo.php: it reads the whole network, not
 * only the consolidation, and leaves in the centres of other entities and the
 * voucher types 13 and 19, unlike the other CHIP reports.
 */
final readonly class RazonabilidadCalculator
{
    private const array PERIOD_EXCLUDED = [7, 102, 100, 101, 103, 104];

    private const array HISTORY_EXCLUDED = [100, 101, 103, 102, 104, 7];

    /** The margin on each side of zero of the warning. */
    private const float REVIEW_MARGIN = 0.1;

    private LectorMovimientos $reader;

    public function __construct(private Connection $db, RedContable $network)
    {
        $this->reader = new LectorMovimientos($network);
    }

    /**
     * @return list<RazonabilidadLine>
     */
    public function calculate(RangoChip $range): array
    {
        $plan = new PlanCuentas($this->db);
        $digits = $plan->detailDigits();

        $balances = new Saldos(['opening', 'debits', 'credits']);
        foreach ($plan->oldChartAccounts($digits) as $account) {
            $balances->seed($account);
        }

        foreach ($this->reader->read($digits, new FiltroMovimientos(excludedTypes: self::PERIOD_EXCLUDED, from: $range->from(), to: $range->to())) as $row) {
            $balances->add($row['account'], 'debits', $row['debits']);
            $balances->add($row['account'], 'credits', $row['credits']);
        }
        foreach ($this->reader->read($digits, new FiltroMovimientos(type: TipoApertura::of($this->db))) as $row) {
            $balances->add($row['account'], 'opening', $row['balance']);
        }
        if ($range->hasHistory()) {
            $history = new FiltroMovimientos(excludedTypes: self::HISTORY_EXCLUDED, from: RangoChip::HISTORY_FROM, to: $range->dayBefore(), withAccount: true);
            foreach ($this->reader->read($digits, $history) as $row) {
                $balances->add($row['account'], 'opening', $row['balance']);
            }
        }
        $balances->rollUp($plan->parentLengths());

        $previous = $range->previousQuarter();
        $loaded = (new SaldosCargados($this->db))->balances($previous['quarter'], $previous['year']);

        $lines = [];
        foreach ($balances->rows() as ['account' => $account, 'amounts' => $amounts]) {
            if ($amounts['opening'] == 0 && $amounts['debits'] == 0 && $amounts['credits'] == 0) {
                continue;
            }
            $name = $plan->storedName($account);
            if ($name === null) {
                continue;
            }
            $closing = PlanCuentas::storedAmount($amounts['opening'] + $amounts['debits'] - $amounts['credits']);
            $isDetail = strlen($account) === $digits;
            $lines[] = new RazonabilidadLine(
                account: $account,
                name: $name,
                opening: PlanCuentas::storedAmount($amounts['opening']),
                closing: $closing,
                chip: (float) ($loaded[PlanCuentas::key($account)] ?? 0),
                isDetail: $isDetail,
                needsReview: $isDetail && self::goesAgainstNature($account, $plan->nature($account), $closing),
            );
        }
        usort($lines, static fn (RazonabilidadLine $a, RazonabilidadLine $b): int => strcmp($a->account, $b->account));

        return $lines;
    }

    /**
     * Classes 2 to 4 of credit nature with a positive balance, and the rest of
     * debit nature with a negative one (amounts are debits less credits).
     */
    private static function goesAgainstNature(string $account, string $nature, float $closing): bool
    {
        return in_array(substr($account, 0, 1), ['2', '3', '4'], true)
            ? $closing > self::REVIEW_MARGIN && ($nature === 'CREDITO' || $nature === 'credito')
            : $closing < -self::REVIEW_MARGIN && ($nature === 'DEBITO' || $nature === 'debito');
    }
}
