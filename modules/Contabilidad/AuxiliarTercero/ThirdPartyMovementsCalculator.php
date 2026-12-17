<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTercero;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

/**
 * Builds the Auxiliar por Tercero report the way the legacy screen
 * (`cont-auxiliartercero.php`) did, so both give the same numbers. Its rules
 * differ from the other ledgers', and are kept as they were:
 *
 * - the period lists every voucher line of the exact third party, in every
 *   account, without type 7. Every other type counts (13, 19 and 100 to 104
 *   included), and so do zero and negative amounts;
 * - the opening balance is the sum of two parts, each grouped by account
 *   with only the first account the database returns taken: the movements
 *   from January 1 of the user's fiscal year (not the period's) to the day
 *   before the period, without type 7; and every type 102 voucher of the
 *   third party, of any date;
 * - a single running balance goes through every line, whatever its account;
 * - the queries are the legacy ones, so the lines come in the same order: by
 *   date, voucher type, voucher number and line.
 */
final class ThirdPartyMovementsCalculator
{
    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $voucherTypes = [];

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $entity)
    {
        $this->names = new LegacyNames($entity);
    }

    public function calculate(ThirdPartyMovementsCriteria $criteria): ThirdPartyMovementsResult
    {
        $openingBalance = $this->openingVouchers($criteria) + $this->priorMovements($criteria);

        $rows = Query::select(
            $this->entity,
            "SELECT DISTINCT comprobante_det.id_det, comprobante_cab.numerotipo, comprobante_cab.tipo_comp, comprobante_cab.fecha,
                    comprobante_det.cuenta, comprobante_det.tercero, comprobante_det.centrocosto, comprobante_det.detalle,
                    comprobante_det.valdebito, comprobante_det.valcredito
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.tercero = ? AND comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1' AND comprobante_cab.tipo_comp <> '7'
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY comprobante_det.id_det
              ORDER BY comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            [$criteria->thirdParty, $criteria->dateFrom, $criteria->dateTo, '%'.$criteria->costCenter.'%'],
        );

        $entries = [];
        $balance = $openingBalance;
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        foreach ($rows as $row) {
            $debit = (float) $row['valdebito'];
            $credit = (float) $row['valcredito'];
            $balanceAfter = $balance + $debit - $credit;
            $account = (string) $row['cuenta'];
            $thirdParty = (string) $row['tercero'];
            $voucherType = $this->voucherType((string) $row['tipo_comp']);
            $entries[] = new ThirdPartyMovementsEntry(
                date: (string) $row['fecha'],
                voucherType: $voucherType['code'],
                voucherTypeName: $voucherType['name'],
                voucherCategory: $voucherType['category'],
                voucherNumber: (string) $row['numerotipo'],
                costCenter: (string) $row['centrocosto'],
                account: $account,
                accountName: $this->names->account($account),
                thirdParty: $thirdParty,
                thirdPartyName: $this->names->thirdParty($thirdParty),
                detail: (string) $row['detalle'],
                balanceBefore: $balance,
                debit: $debit,
                credit: $credit,
                balanceAfter: $balanceAfter,
            );
            $totalDebits += $debit;
            $totalCredits += $credit;
            $balance = $balanceAfter;
        }

        return new ThirdPartyMovementsResult(
            thirdParty: $criteria->thirdParty,
            thirdPartyName: $this->names->thirdParty($criteria->thirdParty),
            openingBalance: $openingBalance,
            entries: $entries,
            totalDebits: $totalDebits,
            totalCredits: $totalCredits,
            closingBalance: $openingBalance + $totalDebits - $totalCredits,
        );
    }

    public function thirdPartyName(string $document): string
    {
        return $this->names->thirdParty($document);
    }

    /**
     * The third party's movements from January 1 of the user's fiscal year
     * to the day before the period, without type 7, grouped by account: only
     * the first account the database returns counts.
     */
    private function priorMovements(ThirdPartyMovementsCriteria $criteria): float
    {
        $rows = Query::select(
            $this->entity,
            "SELECT DISTINCT comprobante_det.cuenta, (SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito)) AS saldof
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.tercero = ? AND comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1' AND comprobante_cab.tipo_comp <> '7'
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY comprobante_det.cuenta
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            [$criteria->thirdParty, $criteria->fiscalYearStart(), $criteria->dayBefore(), '%'.$criteria->costCenter.'%'],
        );

        return (float) ($rows[0]['saldof'] ?? 0);
    }

    /**
     * Every type 102 voucher of the third party, of any date, grouped by
     * account like priorMovements(): only the first account counts.
     */
    private function openingVouchers(ThirdPartyMovementsCriteria $criteria): float
    {
        $rows = Query::select(
            $this->entity,
            "SELECT DISTINCT comprobante_det.cuenta, (SUM(comprobante_det.valdebito) - SUM(comprobante_det.valcredito)) AS saldof
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.tercero = ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1' AND comprobante_cab.tipo_comp = '102'
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY comprobante_det.cuenta
              ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            [$criteria->thirdParty, '%'.$criteria->costCenter.'%'],
        );

        return (float) ($rows[0]['saldof'] ?? 0);
    }

    /**
     * The voucher type's name, code and category (what the voucher screen
     * opens it by), compared as a number as the legacy `codigo=$tipo` did.
     * A type with no row keeps the voucher's own code.
     *
     * @return array{name: string, code: string, category: string}
     */
    private function voucherType(string $type): array
    {
        if (! isset($this->voucherTypes[$type])) {
            $row = Query::select($this->entity, 'SELECT nombre, codigo, id_cat FROM tipo_comprobante WHERE codigo = ? + 0', [$type])[0] ?? null;
            $this->voucherTypes[$type] = [
                'name' => (string) ($row['nombre'] ?? ''),
                'code' => (string) ($row['codigo'] ?? $type),
                'category' => (string) ($row['id_cat'] ?? ''),
            ];
        }

        return $this->voucherTypes[$type];
    }
}
