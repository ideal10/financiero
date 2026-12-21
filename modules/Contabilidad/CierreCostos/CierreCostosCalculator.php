<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\LegacyNames;

/**
 * Builds the two steps of the Cierre de Costos screen with the queries of
 * the legacy page (`cont-cierrecostos.php`), quirks included (see
 * docs/es/contabilidad/cierre-costos.md); each quirk has its own test.
 *
 * Closing of the accounts (Generar and Cerrar Cuentas): for each parameter
 * row, in the order the table returns them, the active vouchers of the
 * month, of every type, on the accounts that start with its account to
 * close, grouped by account and third party. Each group with a balance
 * gives two lines against the row's closing account:
 *
 * - a credit balance: a debit to the account with its third party and a
 *   credit to the closing account with the entity's NIT;
 * - a debit balance: a debit to the closing account with the entity's NIT
 *   and a credit to the account with its third party.
 *
 * Transfer of the result (Calcular and Trasladar Resultado): for each
 * closing account, once, with the transfer account of its first parameter
 * row, the active vouchers of the month on that account, grouped by cost
 * center. Each group's balance, rounded to three decimals, goes to the
 * transfer account, every line with the entity's NIT. The voucher then
 * gets one line per account and cost center, adding up the debits and the
 * credits of the lines that share them, in account and cost center order.
 *
 * A group's cost center (closing) or third party (transfer) is the one of
 * whichever of its lines the database returns, as the legacy GROUP BY left
 * it. The legacy page wrote each amount into a temporary table with PHP's
 * 14 significant digits and the third party cut to 30 characters; the lines
 * keep them that way. Its `tercero LIKE '%%'` only left out a NULL third
 * party, which the column does not allow, so it is not repeated.
 */
final class CierreCostosCalculator
{
    /** Significant digits PHP kept when the legacy page wrote a float into its SQL. */
    private const int LEGACY_PRECISION = 14;

    /** The `tercero` column of the legacy temporary table. */
    private const int THIRD_PARTY_LENGTH = 30;

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    /**
     * The parameter rows, in the order the table returns them, as the
     * legacy page read them.
     *
     * @return list<ParametroCierreCostos>
     */
    public function parameters(): array
    {
        return array_map(
            fn (array $row): ParametroCierreCostos => new ParametroCierreCostos((string) $row['cuentacerrar'], (string) $row['cuentacierre'], (string) $row['cuentatras']),
            $this->rows($this->db->table('contparametroscierrecostos')->select('cuentacerrar', 'cuentacierre', 'cuentatras')),
        );
    }

    /**
     * The entity's NIT (`configbasica`), the last row the legacy page read;
     * blank when there is none.
     */
    public function entityNit(): string
    {
        $rows = $this->rows($this->db->table('configbasica')->select('nit'));

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['nit'];
    }

    /**
     * Generar / Cerrar Cuentas: the balances of the accounts to close and
     * the lines that close them into the closing accounts.
     */
    public function closing(CierreCostosCriteria $criteria): CierreCostosResult
    {
        $entityNit = $this->entityNit();
        $balances = [];
        $lines = [];
        $totals = ['debits' => 0.0, 'credits' => 0.0, 'balance' => 0.0];

        foreach ($this->parameters() as $parameter) {
            $prefix = $parameter->accountToClose;
            $rows = $this->rows(
                $this->vouchers()
                    ->distinct()
                    ->select('comprobante_det.cuenta', 'comprobante_det.tercero')
                    ->selectRaw('SUM(comprobante_det.valdebito) AS debits, SUM(comprobante_det.valcredito) AS credits')
                    ->addSelect('comprobante_det.centrocosto')
                    ->whereRaw('SUBSTR(comprobante_det.cuenta, 1, ?) BETWEEN ? AND ?', [strlen($prefix), $prefix, $prefix])
                    ->whereBetween('comprobante_cab.fecha', [$criteria->firstDay(), $criteria->lastDay()])
                    ->where('comprobante_cab.estado', '1')
                    ->groupBy('comprobante_det.cuenta', 'comprobante_det.tercero')
                    ->orderBy('comprobante_det.cuenta')
                    ->orderBy('comprobante_cab.fecha')
                    ->orderBy('comprobante_cab.tipo_comp')
                    ->orderBy('comprobante_cab.numerotipo')
                    ->orderBy('comprobante_det.id_det'),
            );

            foreach ($rows as $row) {
                $account = (string) $row['cuenta'];
                $thirdParty = (string) $row['tercero'];
                $costCenter = (string) $row['centrocosto'];
                $debits = (float) $row['debits'];
                $credits = (float) $row['credits'];
                $balance = $debits - $credits;

                $balances[] = new SaldoCierreCostos($account, $this->names->account($account), $thirdParty, $this->names->thirdParty($thirdParty), $debits, $credits, $balance);
                if ($balance < 0) {
                    $lines[] = $this->line($account, $thirdParty, $costCenter, abs($balance), 0.0);
                    $lines[] = $this->line($parameter->closingAccount, $entityNit, $costCenter, 0.0, abs($balance));
                } elseif ($balance > 0) {
                    $lines[] = $this->line($parameter->closingAccount, $entityNit, $costCenter, abs($balance), 0.0);
                    $lines[] = $this->line($account, $thirdParty, $costCenter, 0.0, abs($balance));
                }
                $totals['debits'] += $debits;
                $totals['credits'] += $credits;
                $totals['balance'] += $balance;
            }
        }

        return new CierreCostosResult($balances, $lines, $totals);
    }

    /**
     * Calcular / Trasladar Resultado: the balances of the closing accounts
     * and the lines that move them to the transfer accounts.
     */
    public function transfer(CierreCostosCriteria $criteria): CierreCostosResult
    {
        $entityNit = $this->entityNit();
        $balances = [];
        $lines = [];

        foreach ($this->firstRowPerClosingAccount() as $parameter) {
            $rows = $this->rows(
                $this->vouchers()
                    ->distinct()
                    ->select('comprobante_det.cuenta')
                    ->selectRaw('SUM(comprobante_det.valdebito) AS debits, SUM(comprobante_det.valcredito) AS credits')
                    ->addSelect('comprobante_det.centrocosto')
                    ->whereBetween('comprobante_det.cuenta', [$parameter->closingAccount, $parameter->closingAccount])
                    ->whereBetween('comprobante_cab.fecha', [$criteria->firstDay(), $criteria->lastDay()])
                    ->where('comprobante_cab.estado', '1')
                    ->groupBy('comprobante_det.cuenta', 'comprobante_det.centrocosto')
                    ->orderBy('comprobante_det.cuenta')
                    ->orderBy('comprobante_cab.fecha')
                    ->orderBy('comprobante_cab.tipo_comp')
                    ->orderBy('comprobante_cab.numerotipo')
                    ->orderBy('comprobante_det.id_det'),
            );

            foreach ($rows as $row) {
                $account = (string) $row['cuenta'];
                $costCenter = (string) $row['centrocosto'];
                $debits = (float) $row['debits'];
                $credits = (float) $row['credits'];
                $balance = round($debits - $credits, 3);

                $balances[] = new SaldoCierreCostos($account, $this->names->account($account), $entityNit, $this->names->thirdParty($entityNit), round($debits, 2), round($credits, 2), $balance);
                if ($balance < 0) {
                    $lines[] = $this->line($account, $entityNit, $costCenter, abs($balance), 0.0);
                    $lines[] = $this->line($parameter->transferAccount, $entityNit, $costCenter, 0.0, abs($balance));
                } elseif ($balance > 0) {
                    $lines[] = $this->line($parameter->transferAccount, $entityNit, $costCenter, abs($balance), 0.0);
                    $lines[] = $this->line($account, $entityNit, $costCenter, 0.0, abs($balance));
                }
            }
        }

        return new CierreCostosResult($balances, self::perAccountAndCostCenter($lines));
    }

    /**
     * The parameter rows the transfer runs: the first one of each closing
     * account, so a closing account in several rows takes the transfer
     * account of the first.
     *
     * @return list<ParametroCierreCostos>
     */
    private function firstRowPerClosingAccount(): array
    {
        $parameters = [];
        foreach ($this->parameters() as $parameter) {
            $parameters[$parameter->closingAccount] ??= $parameter;
        }

        return array_values($parameters);
    }

    /**
     * The transfer voucher's lines as the legacy page saved them: one per
     * account and cost center, in that order, with the debits and credits
     * of its lines added up and the third party of the first.
     *
     * @param  list<CierreCostosLine>  $lines
     * @return list<CierreCostosLine>
     */
    private static function perAccountAndCostCenter(array $lines): array
    {
        /** @var array<string, array{account: string, third_party: string, cost_center: string, debit: float, credit: float}> $groups */
        $groups = [];
        foreach ($lines as $line) {
            $key = $line->account."\0".$line->costCenter;
            if (! isset($groups[$key])) {
                $groups[$key] = ['account' => $line->account, 'third_party' => $line->thirdParty, 'cost_center' => $line->costCenter, 'debit' => 0.0, 'credit' => 0.0];
            }
            $groups[$key]['debit'] += $line->debit;
            $groups[$key]['credit'] += $line->credit;
        }
        uasort($groups, fn (array $a, array $b): int => strcmp($a['account'], $b['account']) ?: strcmp($a['cost_center'], $b['cost_center']));

        return array_values(array_map(
            fn (array $group): CierreCostosLine => new CierreCostosLine($group['account'], $group['third_party'], $group['cost_center'], $group['debit'], $group['credit']),
            $groups,
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }

    /**
     * The vouchers (`comprobante_cab`) joined to their lines
     * (`comprobante_det`) by type and number, as the legacy comma join did.
     */
    private function vouchers(): Builder
    {
        return $this->db->table('comprobante_cab')
            ->join('comprobante_det', fn (JoinClause $join) => $join->on('comprobante_det.tipo_comp', '=', 'comprobante_cab.tipo_comp')->on('comprobante_det.numerotipo', '=', 'comprobante_cab.numerotipo'));
    }

    private function line(string $account, string $thirdParty, string $costCenter, float $debit, float $credit): CierreCostosLine
    {
        return new CierreCostosLine(
            $account,
            mb_substr($thirdParty, 0, self::THIRD_PARTY_LENGTH),
            $costCenter,
            self::stored($debit),
            self::stored($credit),
        );
    }

    /**
     * The amount as the legacy page wrote it into its SQL: PHP's float to
     * string conversion, 14 significant digits.
     */
    private static function stored(float $amount): float
    {
        return (float) sprintf('%.'.self::LEGACY_PRECISION.'G', $amount);
    }
}
