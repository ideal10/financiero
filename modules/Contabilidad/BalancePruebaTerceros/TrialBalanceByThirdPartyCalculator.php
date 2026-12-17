<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\BalancePrueba\TrialBalanceCalculator;
use Modules\Contabilidad\BalancePrueba\TrialBalanceCriteria;
use App\Query;
use mysqli;

/**
 * Computes the trial balance by third party (balance de prueba por tercero)
 * exactly as the legacy cont-balanceportercero.php did, including its known
 * quirks, which are kept on purpose until accounting decides on them (see
 * docs/es/balance-prueba-terceros.md):
 *
 * - the accounts are the trial balance's (TrialBalanceCalculator, the same
 *   queries), always without the closing vouchers (type 13) and without
 *   leaving out reversals: the legacy screen had neither option, so the
 *   criteria's Cierre and Sin reversión are ignored;
 * - under each account at the report's level go its third parties: the
 *   lines of that exact account in the period, from approved vouchers of
 *   every type but 101, 102 and 103 (so the types 7, 13, 19, 100 and 104
 *   that the account's own row leaves out count here), whatever their sign,
 *   and of the chosen cost centers, added up by third party in the legacy
 *   query's order (a date the database picks from each third party's
 *   lines). They need not add up to the account's row.
 *
 * Everything is read from the entity's own database, as the legacy screen
 * did.
 */
final class TrialBalanceByThirdPartyCalculator
{
    public function __construct(private readonly mysqli $entity)
    {
    }

    /**
     * The active account levels, by id: the number of digits of an account
     * at each level.
     *
     * @return array<int, int>
     */
    public function levels(): array
    {
        return (new TrialBalanceCalculator($this->entity))->levels();
    }

    public function calculate(TrialBalanceCriteria $criteria): TrialBalanceByThirdPartyResult
    {
        $criteria = new TrialBalanceCriteria(
            $criteria->level,
            $criteria->dateFrom,
            $criteria->dateTo,
            $criteria->accountFrom,
            $criteria->accountTo,
            $criteria->costCenters,
        );
        $balance = (new TrialBalanceCalculator($this->entity))->calculate($criteria, [$this->entity]);

        $names = new LegacyNames($this->entity);
        $thirdParties = [];
        foreach ($balance->lines as $line) {
            if ($balance->isDetail($line)) {
                $thirdParties[$line->accountCode] = $this->thirdParties($line->accountCode, $criteria, $names);
            }
        }

        return new TrialBalanceByThirdPartyResult($balance, $thirdParties);
    }

    /**
     * The legacy query, with its comma join and its ORDER BY on a column it
     * does not group by (the database picks each group's date). Third
     * parties on the same date follow their document; the legacy query left
     * their order to the database.
     *
     * @return list<TrialBalanceByThirdPartyEntry>
     */
    private function thirdParties(string $account, TrialBalanceCriteria $criteria, LegacyNames $names): array
    {
        $costCenters = array_values(array_filter($criteria->costCenters, fn (string $costCenter): bool => $costCenter !== ''));
        $costCenterFilter = $costCenters === []
            ? ''
            : 'AND ('.implode(' OR ', array_fill(0, count($costCenters), 'det.centrocosto LIKE ?')).')';

        $rows = Query::select(
            $this->entity,
            "SELECT det.tercero AS tercero, SUM(det.valdebito) AS debito, SUM(det.valcredito) AS credito
               FROM comprobante_cab cab, comprobante_det det
              WHERE det.cuenta = ? AND cab.fecha BETWEEN ? AND ?
                AND det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
                AND cab.estado = '1' AND cab.tipo_comp <> '102' AND cab.tipo_comp <> '103' AND cab.tipo_comp <> '101'
                AND det.cuenta <> '' {$costCenterFilter}
              GROUP BY det.tercero
              ORDER BY cab.fecha ASC, det.tercero ASC",
            [$account, $criteria->dateFrom, $criteria->dateTo, ...$costCenters],
        );

        return array_map(
            fn (array $row): TrialBalanceByThirdPartyEntry => new TrialBalanceByThirdPartyEntry(
                (string) $row['tercero'],
                $names->thirdParty((string) $row['tercero']),
                (float) $row['debito'],
                (float) $row['credito'],
            ),
            $rows,
        );
    }
}
