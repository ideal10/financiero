<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * Builds the Informe Conciliación report with the queries of the legacy
 * screen (`cont-buscaconciliacion.php`): for each detail account of the
 * chart (`cuentasnicsp`) under 1110, by account,
 *
 * - the bank statement file uploaded for exactly the period
 *   (`cont_extractos_conciliacion`, active);
 * - the reconciliation saved for exactly the period (`conciliacion_cab`),
 *   worked out by the Conciliación bancaria screen's ConciliacionCalculator
 *   for the same account and dates, so the report shows the difference that
 *   screen shows on the double click, not the `extractocalc` stored when it
 *   was saved;
 * - the book balance: debits minus credits of the active vouchers up to the
 *   end of the period, from the beginning of time;
 * - the period's movement: debits plus credits of the active vouchers in the
 *   period.
 *
 * An account is listed only when its book balance or its movement is not
 * zero. The legacy quirks are kept (see docs/es/tesoreria/informe-conciliacion.md);
 * each has its own test.
 */
final class ConciliacionBancariaCalculator
{
    public function __construct(
        private readonly Connection $db,
        private readonly ConciliacionCalculator $worksheets,
    ) {
    }

    /**
     * @return list<ConciliacionBancariaLine>
     */
    public function calculate(ConciliacionBancariaCriteria $criteria): array
    {
        $accounts = $this->rows(
            $this->db->table('cuentasnicsp')
                ->select('cuenta', 'nombre')
                ->where('cuenta', 'like', '1110%')
                ->where(fn (Builder $type): Builder => $type->where('tipo', 'Auxiliar')->orWhere('tipo', 'AUXILIAR'))
                ->orderBy('cuenta'),
        );

        $numbers = array_map(fn (array $row): string => (string) $row['cuenta'], $accounts);
        $bookBalances = $this->bookBalances($numbers, $criteria->dateTo);
        $movements = $this->movements($numbers, $criteria);
        $reconciled = $this->reconciledAccounts($criteria);
        $statementFiles = $this->statementFiles($criteria);

        $lines = [];
        foreach ($accounts as $row) {
            $account = (string) $row['cuenta'];
            $key = self::key($account);
            $bookBalance = round($bookBalances[$key] ?? 0.0, 2);
            if ($bookBalance == 0.0 && ($movements[$key] ?? 0.0) == 0.0) {
                continue;
            }

            $lines[] = ConciliacionBancariaLine::compute(
                $account,
                (string) $row['nombre'],
                isset($reconciled[$key])
                    ? $this->worksheets->summarize(new ConciliacionCriteria($account, $criteria->dateFrom, $criteria->dateTo))
                    : null,
                $bookBalance,
                $statementFiles[$key] ?? '',
            );
        }

        return $lines;
    }

    /**
     * The first active statement file of each account for exactly the
     * period, in the order the database reads them.
     *
     * @return array<string, string> by account key
     */
    private function statementFiles(ConciliacionBancariaCriteria $criteria): array
    {
        $files = [];
        foreach ($this->rows(
            $this->db->table('cont_extractos_conciliacion')
                ->select('cuenta', 'archivo')
                ->where('fechaini', $criteria->dateFrom)
                ->where('fechafin', $criteria->dateTo)
                ->where('estado', 'S'),
        ) as $row) {
            $files[self::key((string) $row['cuenta'])] ??= (string) $row['archivo'];
        }

        return $files;
    }

    /**
     * The accounts with a reconciliation saved for exactly the period.
     *
     * @return array<string, true> by account key
     */
    private function reconciledAccounts(ConciliacionBancariaCriteria $criteria): array
    {
        $accounts = [];
        foreach ($this->rows(
            $this->db->table('conciliacion_cab')
                ->select('cuenta')
                ->where('periodo1', $criteria->dateFrom)
                ->where('periodo2', $criteria->dateTo),
        ) as $row) {
            $accounts[self::key((string) $row['cuenta'])] = true;
        }

        return $accounts;
    }

    /**
     * Debits minus credits of each account's lines in the active vouchers
     * dated up to $dateTo. The legacy query starts the range at '', which
     * MariaDB takes as no lower bound.
     *
     * @param  list<string>  $accounts
     * @return array<string, float> by account key
     */
    private function bookBalances(array $accounts, string $dateTo): array
    {
        return $this->sumsByAccount(
            $accounts,
            'SUM(det.valdebito) - SUM(det.valcredito)',
            fn (Builder $query): Builder => $query->whereBetween('cab.fecha', ['', $dateTo]),
        );
    }

    /**
     * Debits plus credits of each account's lines in the active vouchers of
     * the period.
     *
     * @param  list<string>  $accounts
     * @return array<string, float> by account key
     */
    private function movements(array $accounts, ConciliacionBancariaCriteria $criteria): array
    {
        return $this->sumsByAccount(
            $accounts,
            'SUM(det.valdebito) + SUM(det.valcredito)',
            fn (Builder $query): Builder => $query->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo]),
        );
    }

    /**
     * One aggregate of the active vouchers' lines for each of the accounts,
     * in a single query instead of one per account.
     *
     * @param  list<string>  $accounts
     * @param  callable(Builder): Builder  $period
     * @return array<string, float> by account key
     */
    private function sumsByAccount(array $accounts, string $aggregate, callable $period): array
    {
        if ($accounts === []) {
            return [];
        }

        $sums = [];
        foreach ($this->rows(
            $period($this->vouchers())
                ->selectRaw('det.cuenta AS cuenta, '.$aggregate.' AS total')
                ->whereIn('det.cuenta', $accounts)
                ->where('cab.estado', '1')
                ->groupBy('det.cuenta'),
        ) as $row) {
            $sums[self::key((string) $row['cuenta'])] = (float) ($row['total'] ?? 0);
        }

        return $sums;
    }

    /**
     * An account as MariaDB compares it in `cuenta = ?`: trailing spaces do
     * not count, so a row grouped or read under '111005001 ' still belongs
     * to 111005001.
     */
    private static function key(string $account): string
    {
        return rtrim($account, ' ');
    }

    /**
     * The vouchers (`cab`) joined to their lines (`det`) by type and number.
     */
    private function vouchers(): Builder
    {
        return $this->db->table('comprobante_cab as cab')
            ->join('comprobante_det as det', fn (JoinClause $join) => $join->on('det.tipo_comp', '=', 'cab.tipo_comp')->on('det.numerotipo', '=', 'cab.numerotipo'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }
}
