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
 * - the reconciliation saved for exactly the period (`conciliacion_cab`);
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
    public function __construct(private readonly Connection $db)
    {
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

        $lines = [];
        foreach ($accounts as $row) {
            $account = (string) $row['cuenta'];
            $bookBalance = round($this->bookBalance($account, $criteria->dateTo), 2);
            if ($bookBalance == 0.0 && $this->movement($account, $criteria) == 0.0) {
                continue;
            }

            $reconciliation = $this->reconciliation($account, $criteria);
            $lines[] = ConciliacionBancariaLine::compute(
                $account,
                (string) $row['nombre'],
                $reconciliation !== null ? (float) $reconciliation['extractobanc'] : null,
                $reconciliation !== null ? (float) $reconciliation['extractocalc'] : null,
                $bookBalance,
                $this->statementFile($account, $criteria),
            );
        }

        return $lines;
    }

    /**
     * The first active statement file of the account for exactly the period,
     * in the order the database reads them.
     */
    private function statementFile(string $account, ConciliacionBancariaCriteria $criteria): string
    {
        $row = $this->rows(
            $this->db->table('cont_extractos_conciliacion')
                ->select('archivo')
                ->where('cuenta', $account)
                ->where('fechaini', $criteria->dateFrom)
                ->where('fechafin', $criteria->dateTo)
                ->where('estado', 'S')
                ->limit(1),
        )[0] ?? null;

        return (string) ($row['archivo'] ?? '');
    }

    /**
     * The first reconciliation of the account for exactly the period, in the
     * order the database reads them.
     *
     * @return array{extractobanc: mixed, extractocalc: mixed}|null
     */
    private function reconciliation(string $account, ConciliacionBancariaCriteria $criteria): ?array
    {
        $row = $this->rows(
            $this->db->table('conciliacion_cab')
                ->select('extractobanc', 'extractocalc')
                ->where('cuenta', $account)
                ->where('periodo1', $criteria->dateFrom)
                ->where('periodo2', $criteria->dateTo)
                ->limit(1),
        )[0] ?? null;

        return $row !== null ? ['extractobanc' => $row['extractobanc'], 'extractocalc' => $row['extractocalc']] : null;
    }

    /**
     * Debits minus credits of the account's lines in the active vouchers
     * dated up to $dateTo. The legacy query starts the range at '', which
     * MariaDB takes as no lower bound.
     */
    private function bookBalance(string $account, string $dateTo): float
    {
        $row = $this->rows(
            $this->vouchers()
                ->selectRaw('SUM(det.valdebito) - SUM(det.valcredito) AS balance')
                ->where('det.cuenta', $account)
                ->whereBetween('cab.fecha', ['', $dateTo])
                ->where('cab.estado', '1')
                ->groupBy('det.cuenta'),
        )[0] ?? null;

        return (float) ($row['balance'] ?? 0);
    }

    /**
     * Debits plus credits of the account's lines in the active vouchers of
     * the period.
     */
    private function movement(string $account, ConciliacionBancariaCriteria $criteria): float
    {
        $row = $this->rows(
            $this->vouchers()
                ->selectRaw('SUM(det.valdebito) + SUM(det.valcredito) AS movement')
                ->where('det.cuenta', $account)
                ->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
                ->where('cab.estado', '1')
                ->groupBy('det.cuenta'),
        )[0] ?? null;

        return (float) ($row['movement'] ?? 0);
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
