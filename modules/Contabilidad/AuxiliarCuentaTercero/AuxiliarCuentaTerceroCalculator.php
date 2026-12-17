<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentaTercero;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

/**
 * Builds the Auxiliar por Cuenta / Tercero report the way the legacy screen
 * (`cont-auxiliarcuentatercero.php`) did, so both give the same numbers. Its
 * rules differ from the ledger's and the trial balance's, and are kept as
 * they were:
 *
 * - a line is an account and third party with movements in the period; one
 *   with only an opening balance does not show;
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
 * - the queries are the legacy ones, so the lines come in the same order:
 *   by account, then by a date the database picks within each group.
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

        $lines = [];
        $totalOpening = 0.0;
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        foreach ($rows as $row) {
            $account = (string) $row['cuenta'];
            $thirdParty = (string) $row['tercero'];
            $debits = (float) $row['debitos'];
            $credits = (float) $row['creditos'];
            $opening = round($this->openingVouchers($criteria, $account, $thirdParty) + $this->priorMovements($criteria, $account, $thirdParty), 2);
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
     * Every movement of the account and third party before the period, but
     * the opening vouchers of type 7.
     */
    private function priorMovements(AuxiliarCuentaTerceroCriteria $criteria, string $account, string $thirdParty): float
    {
        $consolidatedFilter = $criteria->consolidated ? '' : 'AND comprobante_det.tipo_comp <> 19';
        $rows = Query::select(
            $this->entity,
            "SELECT comprobante_det.cuenta, (SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito)) AS saldof
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.tercero = ? AND comprobante_det.cuenta BETWEEN ? AND ?
                AND comprobante_cab.fecha BETWEEN '' AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1' AND comprobante_cab.tipo_comp <> '7' {$consolidatedFilter}
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY comprobante_det.cuenta
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            [$thirdParty, $account, $account, $criteria->dayBefore(), '%'.$criteria->costCenter.'%'],
        );

        return (float) ($rows === [] ? 0 : $rows[array_key_last($rows)]['saldof']);
    }

    /**
     * The opening vouchers of the period's first year, only when the period
     * starts on January 1 and ends after it: type 102 when the filter's
     * first account (not the line's) has more than 8 digits, type 7 otherwise.
     */
    private function openingVouchers(AuxiliarCuentaTerceroCriteria $criteria, string $account, string $thirdParty): float
    {
        $yearStart = $criteria->yearStart();
        if (! ($criteria->dateFrom <= $yearStart && $criteria->dateTo > $yearStart)) {
            return 0.0;
        }

        $type = strlen($criteria->accountFrom) >= self::OPENING_VOUCHER_MIN_DIGITS ? '102' : '7';
        $consolidatedFilter = $criteria->consolidated ? '' : 'AND comprobante_det.tipo_comp <> 19';
        $rows = Query::select(
            $this->entity,
            "SELECT comprobante_det.cuenta, (SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito)) AS saldof
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.tercero = ? AND comprobante_det.cuenta BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1' AND comprobante_cab.tipo_comp = ?
                AND YEAR(comprobante_cab.fecha) = ? {$consolidatedFilter}
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY comprobante_det.cuenta
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            [$thirdParty, $account, $account, $type, substr($criteria->dateFrom, 0, 4), '%'.$criteria->costCenter.'%'],
        );

        return (float) ($rows[0]['saldof'] ?? 0);
    }
}
