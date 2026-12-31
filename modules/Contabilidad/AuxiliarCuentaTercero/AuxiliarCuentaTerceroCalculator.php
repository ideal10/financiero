<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentaTercero;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

/**
 * Builds the Auxiliar por Cuenta / Tercero report the way the legacy screen
 * (`cont-auxiliarcuentatercero.php`) did, but for the first rule below. Its
 * rules differ from the ledger's and the trial balance's, and are kept as
 * they were:
 *
 * - a line is an account and third party with movements in the period or an
 *   opening balance. The legacy screen left out those with only an opening
 *   balance, so its total was not the account's balance;
 * - the period leaves out the types 7, 100 to 104 and, unless consolidated,
 *   19; the closing vouchers (13) always count, and so do zero and negative
 *   amounts. Nothing is left out for reversals or other entities;
 * - the third party filter matches anywhere in the document in the period,
 *   while each line's opening balance is that exact third party's;
 * - the opening balance is every movement before the period, from the first
 *   voucher on, without type 7 (100 to 104 and 13 included), plus, only when
 *   the period starts on January 1 and ends after it, that year's opening
 *   vouchers: type 102 when the first account of the filter has more than 8
 *   digits, type 7 otherwise;
 * - the query of the period is the legacy one, so its lines come in the same
 *   order: by account, then by a date the database picks within each group.
 *   The lines with only an opening balance go after them in their account, by
 *   third party.
 */
final class AuxiliarCuentaTerceroCalculator
{
    /** A first account longer than this takes the opening vouchers of type 102 instead of 7. */
    private const int OPENING_VOUCHER_MIN_DIGITS = 9;

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $entity)
    {
        $this->names = new LegacyNames($entity);
    }

    public function calculate(AuxiliarCuentaTerceroCriteria $criteria): AuxiliarCuentaTerceroResult
    {
        $costCenter = '%'.$criteria->costCenter.'%';
        $consolidatedFilter = $criteria->consolidated ? '' : 'AND comprobante_det.tipo_comp <> 19';

        $rows = Query::select(
            $this->entity,
            "SELECT comprobante_det.cuenta, comprobante_det.tercero, SUM(comprobante_det.valdebito) AS debitos, SUM(comprobante_det.valcredito) AS creditos
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.tercero LIKE ? AND comprobante_det.cuenta BETWEEN ? AND ?
                AND comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1' AND comprobante_cab.tipo_comp <> '7' AND comprobante_cab.tipo_comp <> '102'
                AND comprobante_cab.tipo_comp <> '100' AND comprobante_cab.tipo_comp <> '101' AND comprobante_cab.tipo_comp <> '103'
                AND comprobante_cab.tipo_comp <> '104' {$consolidatedFilter}
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY comprobante_det.cuenta, comprobante_det.tercero
              ORDER BY comprobante_det.cuenta, comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            ['%'.$criteria->thirdParty.'%', $criteria->accountFrom, $criteria->accountTo, $criteria->dateFrom, $criteria->dateTo, $costCenter],
        );

        $openings = $this->openingBalances($criteria);
        foreach ($rows as $index => $row) {
            $key = $this->key($row);
            $rows[$index]['saldo'] = $openings[$key]['saldo'] ?? 0.0;
            unset($openings[$key]);
        }
        foreach ($openings as $opening) {
            if ($opening['saldo'] !== 0.0) {
                $rows[] = [...$opening, 'debitos' => 0, 'creditos' => 0];
            }
        }
        // Some accounts are stored with a trailing blank, which the database ignores when it orders them.
        usort($rows, fn (array $a, array $b): int => strcmp(rtrim((string) $a['cuenta']), rtrim((string) $b['cuenta'])));

        $this->names->preload(array_column($rows, 'cuenta'), array_column($rows, 'tercero'));

        $lines = [];
        $totalOpening = 0.0;
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        foreach ($rows as $row) {
            $account = (string) $row['cuenta'];
            $thirdParty = (string) $row['tercero'];
            $debits = (float) $row['debitos'];
            $credits = (float) $row['creditos'];
            $opening = $row['saldo'];
            $lines[] = new AuxiliarCuentaTerceroLine(
                account: $account,
                accountName: $this->names->account($account),
                thirdParty: $thirdParty,
                thirdPartyName: $this->names->thirdParty($thirdParty),
                openingBalance: $opening,
                debits: $debits,
                credits: $credits,
                closingBalance: $opening + $debits - $credits,
            );
            $totalOpening += $opening;
            $totalDebits += $debits;
            $totalCredits += $credits;
        }

        return new AuxiliarCuentaTerceroResult(
            lines: $lines,
            totalOpeningBalance: $totalOpening,
            totalDebits: $totalDebits,
            totalCredits: $totalCredits,
            totalClosingBalance: $totalOpening + $totalDebits - $totalCredits,
        );
    }

    public function accountName(string $account): string
    {
        return $this->names->account($account);
    }

    public function thirdPartyName(string $document): string
    {
        return $this->names->thirdParty($document);
    }

    /**
     * The opening balance of every account and third party of the filters, by
     * key(), in order of third party.
     *
     * @return array<string, array{cuenta: string, tercero: string, saldo: float}>
     */
    private function openingBalances(AuxiliarCuentaTerceroCriteria $criteria): array
    {
        $balances = [];
        foreach ([...$this->openingVouchers($criteria), ...$this->priorMovements($criteria)] as $row) {
            $key = $this->key($row);
            $balances[$key] ??= ['cuenta' => (string) $row['cuenta'], 'tercero' => (string) $row['tercero'], 'saldo' => 0.0];
            $balances[$key]['saldo'] += (float) $row['saldof'];
        }
        foreach ($balances as $key => $balance) {
            // Adding zero turns a -0.0 into 0.0.
            $balances[$key]['saldo'] = round($balance['saldo'], 2) + 0.0;
        }
        uasort($balances, fn (array $a, array $b): int => strcmp($a['tercero'], $b['tercero']));

        return $balances;
    }

    /**
     * An account and third party, alike for the values the database compares
     * as equal (letter case and trailing blanks).
     *
     * @param  array<string, mixed>  $row
     */
    private function key(array $row): string
    {
        return mb_strtoupper(rtrim((string) $row['cuenta']).'|'.rtrim((string) $row['tercero']));
    }

    /**
     * Every movement before the period, but the opening vouchers of type 7.
     * The lines of the accounts are read before their vouchers
     * (STRAIGHT_JOIN): on its own the database goes through every voucher
     * before the period, which takes up to three times as long.
     *
     * @return list<array<string, mixed>>
     */
    private function priorMovements(AuxiliarCuentaTerceroCriteria $criteria): array
    {
        return $this->balances($criteria, "comprobante_cab.fecha BETWEEN '' AND ? AND comprobante_cab.tipo_comp <> '7'", [$criteria->dayBefore()], 'comprobante_det STRAIGHT_JOIN comprobante_cab');
    }

    /**
     * The opening vouchers of the period's first year, only when the period
     * starts on January 1 and ends after it: type 102 when the filter's
     * first account (not the line's) has more than 8 digits, type 7 otherwise.
     *
     * @return list<array<string, mixed>>
     */
    private function openingVouchers(AuxiliarCuentaTerceroCriteria $criteria): array
    {
        $yearStart = $criteria->yearStart();
        if (! ($criteria->dateFrom <= $yearStart && $criteria->dateTo > $yearStart)) {
            return [];
        }

        $type = strlen($criteria->accountFrom) >= self::OPENING_VOUCHER_MIN_DIGITS ? '102' : '7';

        return $this->balances($criteria, 'comprobante_cab.tipo_comp = ? AND YEAR(comprobante_cab.fecha) = ?', [$type, substr($criteria->dateFrom, 0, 4)]);
    }

    /**
     * The balance (`saldof`) of each account and third party of the filters
     * in the approved vouchers that meet the condition.
     *
     * @param  list<string>  $parameters  of the condition
     * @return list<array<string, mixed>>
     */
    private function balances(AuxiliarCuentaTerceroCriteria $criteria, string $condition, array $parameters, string $tables = 'comprobante_cab, comprobante_det'): array
    {
        $consolidatedFilter = $criteria->consolidated ? '' : 'AND comprobante_det.tipo_comp <> 19';

        return Query::select(
            $this->entity,
            "SELECT comprobante_det.cuenta, comprobante_det.tercero, (SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito)) AS saldof
               FROM {$tables}
              WHERE comprobante_det.tercero LIKE ? AND comprobante_det.cuenta BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1' AND {$condition} {$consolidatedFilter}
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY comprobante_det.cuenta, comprobante_det.tercero",
            ['%'.$criteria->thirdParty.'%', $criteria->accountFrom, $criteria->accountTo, ...$parameters, '%'.$criteria->costCenter.'%'],
        );
    }
}
