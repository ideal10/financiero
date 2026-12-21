<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Query;
use DateTimeImmutable;
use mysqli;

/**
 * Builds the Conciliación bancaria worksheet of a bank account and period
 * with the queries of the legacy screen (cont-conciliacionNuevo.php through
 * contabilidad_vue/procesos ConciliacionController::generate()):
 *
 * - the statement balance of the reconciliation saved for exactly the period
 *   (`conciliacion_cab`);
 * - the opening book balance: debits minus credits of the active vouchers up
 *   to the day before the start date, from the beginning of time;
 * - the closing book balance: the opening one plus the period's debits minus
 *   credits, leaving out voucher types 7 and 102;
 * - the vouchers of the account up to the end date, leaving out types 7, 102
 *   and 103 (and 104 when the period starts after 2018-01-01), one row each,
 *   marked with the reconciliations saved (`conciliacion`).
 *
 * The legacy quirks are kept (see docs/es/tesoreria/conciliacion-bancaria.md); each has
 * its own test.
 */
final class ConciliacionCalculator
{
    /** A difference from 0 up to this many pesos counts as none (a negative one does not). */
    private const float TOLERANCE = 1.0;

    /** Whether a voucher type matches two `tipo_comprobante` rows, once asked. */
    private ?bool $voucherTypesRepeat = null;

    public function __construct(private readonly mysqli $entity)
    {
    }

    public function calculate(ConciliacionCriteria $criteria): ConciliacionWorksheet
    {
        return $this->work($criteria, withEntries: true);
    }

    /**
     * The same balances, totals and difference as calculate(), without the
     * vouchers (entries is empty): for the Informe conciliación, which only
     * shows the difference. It skips what only the rows need (the voucher
     * type and third party names, the reconciliation elsewhere that locks a
     * switch) and reads the vouchers in the same order, so the totals add
     * up exactly as on the screen.
     */
    public function summarize(ConciliacionCriteria $criteria): ConciliacionWorksheet
    {
        return $this->work($criteria, withEntries: false);
    }

    private function work(ConciliacionCriteria $criteria, bool $withEntries): ConciliacionWorksheet
    {
        $openingBalance = $this->openingBalance($criteria);
        $closingBalance = $this->periodMovement($criteria) + $openingBalance;

        $current = $this->firstByVoucher(Query::select(
            $this->entity,
            'SELECT id_comp, periodo1, periodo2 FROM conciliacion WHERE cuenta = ? AND periodo2 BETWEEN ? AND ?',
            [$criteria->account, $criteria->dateFrom, $criteria->dateTo],
        ));
        $previous = $this->firstByVoucher(Query::select(
            $this->entity,
            'SELECT id_comp, periodo1, periodo2 FROM conciliacion WHERE cuenta = ? AND periodo2 <= ?',
            [$criteria->account, $criteria->dateFrom],
        ));
        $elsewhere = $withEntries ? $this->firstByVoucher(Query::select(
            $this->entity,
            'SELECT id_comp, periodo1, periodo2 FROM conciliacion WHERE cuenta = ? AND periodo2 NOT BETWEEN ? AND ?',
            [$criteria->account, substr($criteria->dateFrom, 0, 4).'-01-01', $criteria->dateTo],
        )) : [];
        $lastDayOfEndMonth = (new DateTimeImmutable($criteria->dateTo))->format('Y-m-t');

        $entries = [];
        $reconciledDebit = $reconciledCredit = $pendingDebit = $pendingCredit = $totalDebit = $totalCredit = 0.0;
        foreach ($withEntries ? $this->vouchers($criteria) : $this->voucherTotals($criteria) as $row) {
            $entry = ConciliacionEntry::fromRow($row);
            $key = $entry->voucherKey;
            $isChecked = isset($current[$key]);
            $reconciledFrom = $isChecked ? (string) $current[$key]['periodo1'] : '';
            $reconciledThrough = $isChecked ? (string) $current[$key]['periodo2'] : '';

            /* A voucher dated on or before the start date reconciled up to it belongs to an earlier reconciliation. */
            if (! $isChecked && $entry->date <= $criteria->dateFrom && isset($previous[$key])) {
                continue;
            }

            $totalDebit += $entry->debit;
            $totalCredit += $entry->credit;
            if ($isChecked) {
                $reconciledDebit += $entry->debit;
                $reconciledCredit += $entry->credit;
            } else {
                $pendingDebit += $entry->debit;
                $pendingCredit += $entry->credit;
            }
            if (! $withEntries) {
                continue;
            }

            $canToggle = $reconciledThrough !== '' && $lastDayOfEndMonth >= $reconciledThrough;
            if (! $canToggle && isset($elsewhere[$key])) {
                $reconciledThrough = (string) $elsewhere[$key]['periodo2'];
            } else {
                $canToggle = true;
            }

            $entries[] = $entry->with($isChecked, $isChecked, $canToggle, $reconciledFrom, $reconciledThrough);
        }
        usort($entries, fn (ConciliacionEntry $a, ConciliacionEntry $b): int => $a->date <=> $b->date);

        $statementBalance = round($this->statementBalance($criteria), 2);
        $closingBalance = round($closingBalance, 2);
        $calculated = $closingBalance - $pendingDebit + $pendingCredit;
        $difference = $statementBalance - $calculated;
        if ($difference >= 0 && $difference <= self::TOLERANCE) {
            $difference = 0.0;
        }

        return new ConciliacionWorksheet(
            $statementBalance,
            $difference,
            round($openingBalance, 2),
            $closingBalance,
            $reconciledDebit,
            $reconciledCredit,
            $pendingDebit,
            $pendingCredit,
            $totalDebit,
            $totalCredit,
            $calculated,
            $entries,
        );
    }

    /**
     * The statement balance of the first reconciliation saved for exactly the
     * period, zero with none.
     */
    private function statementBalance(ConciliacionCriteria $criteria): float
    {
        $row = Query::select(
            $this->entity,
            'SELECT extractobanc FROM conciliacion_cab WHERE cuenta = ? AND periodo1 = ? AND periodo2 = ? LIMIT 1',
            [$criteria->account, $criteria->dateFrom, $criteria->dateTo],
        )[0] ?? null;

        return (float) ($row['extractobanc'] ?? 0);
    }

    /**
     * Debits minus credits of the account's lines in the active vouchers up to
     * the day before the start date, of every voucher type. The legacy query
     * starts the range at '', which MariaDB takes as no lower bound.
     */
    private function openingBalance(ConciliacionCriteria $criteria): float
    {
        $dayBefore = (new DateTimeImmutable($criteria->dateFrom))->modify('-1 day')->format('Y-m-d');
        $row = Query::select(
            $this->entity,
            "SELECT COALESCE((SUM(T2.valdebito) - SUM(T2.valcredito)), 0) AS balance
               FROM comprobante_cab AS T1
              INNER JOIN comprobante_det AS T2 ON T2.tipo_comp = T1.tipo_comp AND T2.numerotipo = T1.numerotipo
              WHERE T2.cuenta = ? AND T1.estado = '1' AND T2.cuenta != '' AND T1.fecha BETWEEN '' AND ?",
            [$criteria->account, $dayBefore],
        )[0] ?? null;

        return (float) ($row['balance'] ?? 0);
    }

    /**
     * Debits minus credits of the account's lines in the period's active
     * vouchers, leaving out types 7 and 102, added up line by line as the
     * legacy screen did.
     */
    private function periodMovement(ConciliacionCriteria $criteria): float
    {
        $rows = Query::select(
            $this->entity,
            "SELECT COALESCE(SUM(T2.valdebito), 0) AS debit, COALESCE(SUM(T2.valcredito), 0) AS credit
               FROM comprobante_cab AS T1
              INNER JOIN comprobante_det AS T2 ON T2.tipo_comp = T1.tipo_comp AND T2.numerotipo = T1.numerotipo
              WHERE T2.cuenta = ? AND T1.estado = '1' AND T1.tipo_comp NOT IN (7, 102)
                AND T2.cuenta != '' AND T1.fecha BETWEEN ? AND ?
              GROUP BY T1.tipo_comp, T1.numerotipo, T2.id_det",
            [$criteria->account, $criteria->dateFrom, $criteria->dateTo],
        );
        $debit = $credit = 0.0;
        foreach ($rows as $row) {
            $debit += (float) $row['debit'];
            $credit += (float) $row['credit'];
        }

        return $debit - $credit;
    }

    /**
     * The account's active vouchers up to the end date, one row each with its
     * lines on the account added up; the other columns come from whichever of
     * its lines the database reads first.
     *
     * @return list<array<string, mixed>>
     */
    private function vouchers(ConciliacionCriteria $criteria): array
    {
        $excludedTypes = $criteria->dateFrom > '2018-01-01' ? "'7', '102', '103', '104'" : "'7', '102', '103'";

        return Query::select(
            $this->entity,
            "SELECT cab.id_comp, CONCAT(det.tipo_comp, ' ', det.numerotipo) AS id_comp_det, cab.numerotipo, cab.tipo_comp,
                    cab.fecha, cab.concepto, det.id_det, det.cuenta, det.tercero, det.centrocosto, det.cheque,
                    COALESCE(SUM(det.valdebito), 0) AS debito, COALESCE(SUM(det.valcredito), 0) AS credito,
                    tipo.nombre AS nombre_comp, tipo.codigo AS codigo_comp, tipo.id_cat AS categoria_comp,
                    CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                         THEN CONCAT(t.nombre1, ' ', t.nombre2, ' ', t.apellido1, ' ', t.apellido2)
                         ELSE t.razonsocial END AS nombre_tercero
               FROM comprobante_cab cab
              INNER JOIN comprobante_det det ON det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
               LEFT JOIN tipo_comprobante tipo ON tipo.codigo = cab.tipo_comp
               LEFT JOIN terceros t ON t.cedulanit = det.tercero
              WHERE det.cuenta = ? AND cab.estado = '1' AND cab.tipo_comp NOT IN ({$excludedTypes})
                AND cab.fecha BETWEEN '' AND ?
              GROUP BY det.tipo_comp, det.numerotipo
              ORDER BY cab.fecha ASC, cab.tipo_comp ASC, cab.numerotipo ASC",
            [$criteria->account, $criteria->dateTo],
        );
    }

    /**
     * What summarize() needs of vouchers(): the same vouchers, grouped and
     * ordered the same way, with only the key, the date and the amounts.
     *
     * The third party join goes: `terceros.cedulanit` is unique, so it
     * never repeats a line. The voucher type join goes too when no voucher
     * type matches two `tipo_comprobante` rows (its `codigo` is unique in
     * some entities only): then it repeats nothing either, and MariaDB can
     * only run it as a block nested loop, the text code against the numeric
     * type, which made this query most of the report's time. Without it the
     * query starts from the account's lines (STRAIGHT_JOIN) instead of
     * every voucher header in history. Each sum is then over the few lines
     * of one voucher, so the join order does not change it beyond the last
     * digits, which the cents rounding drops.
     *
     * @return list<array<string, mixed>>
     */
    private function voucherTotals(ConciliacionCriteria $criteria): array
    {
        $excludedTypes = $criteria->dateFrom > '2018-01-01' ? "'7', '102', '103', '104'" : "'7', '102', '103'";
        $from = $this->voucherTypesRepeat()
            ? 'comprobante_cab cab
              INNER JOIN comprobante_det det ON det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
               LEFT JOIN tipo_comprobante tipo ON tipo.codigo = cab.tipo_comp'
            : 'comprobante_det det
              STRAIGHT_JOIN comprobante_cab cab ON cab.tipo_comp = det.tipo_comp AND cab.numerotipo = det.numerotipo';

        return Query::select(
            $this->entity,
            "SELECT CONCAT(det.tipo_comp, ' ', det.numerotipo) AS id_comp_det, cab.fecha,
                    COALESCE(SUM(det.valdebito), 0) AS debito, COALESCE(SUM(det.valcredito), 0) AS credito
               FROM {$from}
              WHERE det.cuenta = ? AND cab.estado = '1' AND cab.tipo_comp NOT IN ({$excludedTypes})
                AND cab.fecha BETWEEN '' AND ?
              GROUP BY det.tipo_comp, det.numerotipo
              ORDER BY cab.fecha ASC, cab.tipo_comp ASC, cab.numerotipo ASC",
            [$criteria->account, $criteria->dateTo],
        );
    }

    /**
     * Whether a voucher type in use matches more than one `tipo_comprobante`
     * row, compared as vouchers() joins them; asked once per calculator.
     */
    private function voucherTypesRepeat(): bool
    {
        return $this->voucherTypesRepeat ??= Query::select(
            $this->entity,
            'SELECT used.tipo_comp
               FROM (SELECT DISTINCT tipo_comp FROM comprobante_cab) AS used
               JOIN tipo_comprobante tipo ON tipo.codigo = used.tipo_comp
              GROUP BY used.tipo_comp
             HAVING COUNT(*) > 1
              LIMIT 1',
        ) !== [];
    }

    /**
     * The reconciliation rows by voucher, keeping the first one the database
     * reads for each, as the legacy screen looked them up.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, array<string, mixed>>
     */
    private function firstByVoucher(array $rows): array
    {
        $byVoucher = [];
        foreach ($rows as $row) {
            $byVoucher[(string) $row['id_comp']] ??= $row;
        }

        return $byVoucher;
    }
}
