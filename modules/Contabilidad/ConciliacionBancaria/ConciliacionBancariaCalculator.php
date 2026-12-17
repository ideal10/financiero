<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Query;
use mysqli;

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
 * zero. The legacy quirks are kept (see docs/es/informe-conciliacion.md);
 * each has its own test.
 */
final class ConciliacionBancariaCalculator
{
    public function __construct(private readonly mysqli $entity)
    {
    }

    /**
     * @return list<ConciliacionBancariaLine>
     */
    public function calculate(ConciliacionBancariaCriteria $criteria): array
    {
        $accounts = Query::select(
            $this->entity,
            "SELECT cuenta, nombre FROM cuentasnicsp WHERE cuenta LIKE '1110%' AND (tipo = 'Auxiliar' OR tipo = 'AUXILIAR') ORDER BY cuenta",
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
        $row = Query::select(
            $this->entity,
            "SELECT archivo FROM cont_extractos_conciliacion WHERE cuenta = ? AND fechaini = ? AND fechafin = ? AND estado = 'S' LIMIT 1",
            [$account, $criteria->dateFrom, $criteria->dateTo],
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
        $row = Query::select(
            $this->entity,
            'SELECT extractobanc, extractocalc FROM conciliacion_cab WHERE cuenta = ? AND periodo1 = ? AND periodo2 = ? LIMIT 1',
            [$account, $criteria->dateFrom, $criteria->dateTo],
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
        $row = Query::select(
            $this->entity,
            "SELECT SUM(det.valdebito) - SUM(det.valcredito) AS balance
               FROM comprobante_cab AS cab
              INNER JOIN comprobante_det AS det ON det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
              WHERE det.cuenta = ? AND cab.fecha BETWEEN '' AND ? AND cab.estado = '1'
              GROUP BY det.cuenta",
            [$account, $dateTo],
        )[0] ?? null;

        return (float) ($row['balance'] ?? 0);
    }

    /**
     * Debits plus credits of the account's lines in the active vouchers of
     * the period.
     */
    private function movement(string $account, ConciliacionBancariaCriteria $criteria): float
    {
        $row = Query::select(
            $this->entity,
            "SELECT SUM(det.valdebito) + SUM(det.valcredito) AS movement
               FROM comprobante_cab AS cab
              INNER JOIN comprobante_det AS det ON det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
              WHERE det.cuenta = ? AND cab.fecha BETWEEN ? AND ? AND cab.estado = '1'
              GROUP BY det.cuenta",
            [$account, $criteria->dateFrom, $criteria->dateTo],
        )[0] ?? null;

        return (float) ($row['movement'] ?? 0);
    }
}
