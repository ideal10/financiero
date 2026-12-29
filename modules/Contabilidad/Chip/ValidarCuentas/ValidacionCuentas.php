<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\ValidarCuentas;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\Contabilidad\BalancePrueba\SaldoCuenta;
use Modules\Contabilidad\BalancePrueba\Valor;
use Modules\Contabilidad\Chip\PlanCuentas;
use Modules\Contabilidad\RazonabilidadSaldos\RazonabilidadSaldosCalculator;
use Modules\Contabilidad\VariacionesRelativas\PeriodoChip;

/**
 * The trial balance of a CHIP period at the six-digit level and the accounts
 * in it that the CGN's catalog (`chipcuentas`) does not have. Replaces the
 * "Validar CGN" of cont-validarcuentaschip.php, which writes nothing.
 *
 * Legacy quirks kept (docs/es/contabilidad/chip-parametros.md), each with a
 * test:
 *
 * - the period always ends on day 31 of its last month;
 * - the opening balance is every opening voucher (type 102, or 7 when the
 *   entity has no type 102), whatever its date, plus the movements from
 *   2018-01-01 to the day before the period;
 * - type 19 and the closing vouchers count; other entities' cost centers
 *   count; a line without cost center (NULL) does not;
 * - an account outside the active six-digit chart shows only when it has
 *   both an opening balance and movements (the legacy temporary table
 *   refused its row), though its amounts add up into its parents;
 * - an account whose name breaks the legacy SQL quoting does not show;
 * - names are cut to 100 characters and computed amounts to PHP's 14
 *   significant digits.
 */
final readonly class ValidacionCuentas
{
    private const string FIRST_DAY = '2018-01-01';

    private const string ACCOUNT_FROM = '1';

    private const string ACCOUNT_TO = '9999999999999';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @throws \Modules\Contabilidad\Chip\InvalidChip when the account levels are not configured
     *
     * @return array{lines: list<array{account: string, name: string, opening: float, debit: float, credit: float, closing: float, detail: bool}>, totals: array{opening: float, debit: float, credit: float, closing: float}, missing: list<array{account: string, name: string}>}
     */
    public function of(int $year, PeriodoChip $period): array
    {
        $plan = new PlanCuentas($this->db);
        $digits = $plan->detailDigits();
        $balances = $this->balances($plan, $year, $period, $digits);
        $this->rollUp($balances, $plan->parentLengths());

        $known = [];
        foreach ($this->db->table('chipcuentas')->pluck('cuenta') as $account) {
            $known[(string) (float) $account] = true;
        }

        $totals = ['opening' => 0.0, 'debit' => 0.0, 'credit' => 0.0, 'closing' => 0.0];
        $lines = [];
        foreach ($balances as $balance) {
            if (! $this->isShown($balance)) {
                continue;
            }
            $account = RazonabilidadSaldosCalculator::sqlStringValue($balance->code);
            $name = $plan->storedName($balance->code);
            if ($account === null || $name === null) {
                continue;
            }
            $lines[] = [
                'account' => $account,
                'name' => $name,
                'opening' => $balance->opening->stored(),
                'debit' => $balance->debits->stored(),
                'credit' => $balance->credits->stored(),
                'closing' => Valor::computed($balance->opening->value() + $balance->debits->value() - $balance->credits->value())->stored(),
                'detail' => strlen($account) === $digits,
            ];
        }
        usort($lines, static fn (array $a, array $b): int => strcmp($a['account'], $b['account']));

        $missing = [];
        foreach ($lines as $line) {
            if ($line['detail']) {
                foreach (array_keys($totals) as $column) {
                    $totals[$column] += $line[$column];
                }
            }
            if (strlen($line['account']) === 6 && ! (is_numeric($line['account']) && isset($known[(string) (float) $line['account']]))) {
                $missing[] = ['account' => $line['account'], 'name' => $plan->name($line['account'])];
            }
        }

        return ['lines' => $lines, 'totals' => $totals, 'missing' => $missing];
    }

    /**
     * Keyed by account in the order the legacy array got them, which is the
     * order the roll-up adds them in.
     *
     * @return array<array-key, SaldoCuenta>
     */
    private function balances(PlanCuentas $plan, int $year, PeriodoChip $period, int $digits): array
    {
        $from = sprintf('%d-%s-01', $year, substr($period->code, 1, 2));
        $to = sprintf('%d-%s-31', $year, substr($period->code, 3, 2));
        $dayBefore = (new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');

        $balances = [];
        foreach ($plan->nicspAccounts($digits) as $account) {
            $balances[$account] = SaldoCuenta::zero($account);
        }
        $balance = static function (string $account) use (&$balances): SaldoCuenta {
            return $balances[$account] ??= new SaldoCuenta($account);
        };

        foreach ($this->sums($digits, 'SUM(comprobante_det.valdebito) AS debito, SUM(comprobante_det.valcredito) AS credito', 'AND comprobante_cab.fecha BETWEEN ? AND ? AND comprobante_det.tipo_comp NOT IN (7, 102, 100, 101, 103, 104)', [$from, $to]) as $row) {
            $account = $balance((string) $row->cuenta);
            $account->debits = Valor::read((float) $row->debito);
            $account->credits = Valor::read((float) $row->credito);
        }

        $openingType = $this->db->table('tipo_comprobante')->where('codigo', 102)->exists() ? 102 : 7;
        $sum = 'SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito) AS saldo';
        foreach ($this->sums($digits, $sum, 'AND comprobante_det.tipo_comp = ?', [$openingType]) as $row) {
            $balance((string) $row->cuenta)->opening = Valor::read((float) $row->saldo);
        }

        if ($dayBefore >= self::FIRST_DAY) {
            foreach ($this->sums($digits, $sum, "AND comprobante_det.tipo_comp NOT IN (100, 101, 103, 102, 104, 7) AND comprobante_det.cuenta != '' AND comprobante_cab.fecha BETWEEN ? AND ?", [self::FIRST_DAY, $dayBefore]) as $row) {
                $account = $balance((string) $row->cuenta);
                $account->opening = $account->opening->add((float) $row->saldo, true);
            }
        }

        return $balances;
    }

    /**
     * @param  list<string|int>  $parameters
     * @return list<object>
     */
    private function sums(int $digits, string $sums, string $filter, array $parameters): array
    {
        $account = "SUBSTR(comprobante_det.cuenta, 1, {$digits})";

        return $this->db->select(
            "SELECT DISTINCT {$account} AS cuenta, {$sums}
               FROM comprobante_det, comprobante_cab
              WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = 1
                AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)
                {$filter}
                AND {$account} >= ? AND {$account} <= ?
                AND comprobante_det.centrocosto LIKE '%%'
              GROUP BY {$account}
              ORDER BY comprobante_det.cuenta",
            [...$parameters, self::ACCOUNT_FROM, self::ACCOUNT_TO],
        );
    }

    /**
     * Adds every account into its parents, one level at a time; an account
     * exactly as long as a level is added into itself, as in the legacy loop.
     *
     * @param  array<array-key, SaldoCuenta>  $balances
     * @param  list<int>  $levels
     */
    private function rollUp(array &$balances, array $levels): void
    {
        foreach ($levels as $length) {
            foreach (array_keys($balances) as $key) {
                $child = $balances[$key];
                $code = substr($child->code, 0, $length);
                if (strlen($child->code) < $length || $code === '') {
                    continue;
                }
                $parent = $balances[$code] ??= SaldoCuenta::zero($code);
                [$opening, $debits, $credits] = [$child->opening->value(), $child->debits->value(), $child->credits->value()];
                $parent->opening = $parent->opening->add($opening, true);
                $parent->debits = $parent->debits->add($debits, true);
                $parent->credits = $parent->credits->add($credits, true);
            }
        }
    }

    private function isShown(SaldoCuenta $balance): bool
    {
        $amounts = [$balance->opening, $balance->debits, $balance->credits];
        foreach ($amounts as $amount) {
            if ($amount->isMissing()) {
                return false;
            }
        }

        return array_filter($amounts, static fn (Valor $amount): bool => round($amount->value(), 2) != 0) !== [];
    }
}
