<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator;
use Modules\Contabilidad\BalancePrueba\BalancePruebaCriteria;
use App\Query;
use mysqli;

/**
 * Computes the trial balance by third party (balance de prueba por tercero)
 * exactly as the legacy cont-balanceportercero.php did, including its known
 * quirks, which are kept on purpose until accounting decides on them (see
 * docs/es/contabilidad/balance-prueba-terceros.md):
 *
 * - the accounts are the trial balance's (BalancePruebaCalculator, the same
 *   queries), always without the closing vouchers (type 13) and without
 *   leaving out reversals: the legacy screen had neither option, so the
 *   criteria's Cierre and Sin reversión are ignored;
 * - under each account at the report's level go its third parties: the
 *   lines of that exact account in the period, from approved vouchers of
 *   every type but 101, 102 and 103 (so the types 7, 13, 19, 100 and 104
 *   that the account's own row leaves out count here), whatever their sign,
 *   and of the chosen cost centers, added up by third party in the order of
 *   their first date (the legacy query ordered them by a date the database
 *   picked from their lines). They need not add up to the account's row.
 *
 * Everything is read from the entity's own database, as the legacy screen
 * did.
 */
final class BalancePruebaTercerosCalculator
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
        return (new BalancePruebaCalculator($this->entity))->levels();
    }

    public function calculate(BalancePruebaCriteria $criteria): BalancePruebaTercerosResult
    {
        $criteria = new BalancePruebaCriteria(
            $criteria->level,
            $criteria->dateFrom,
            $criteria->dateTo,
            $criteria->accountFrom,
            $criteria->accountTo,
            $criteria->costCenters,
        );
        $balance = (new BalancePruebaCalculator($this->entity))->calculate($criteria, [$this->entity]);

        $accounts = [];
        foreach ($balance->lines as $line) {
            if ($balance->isDetail($line)) {
                $accounts[] = $line->accountCode;
            }
        }
        $thirdParties = $this->thirdParties($accounts, $criteria);

        return new BalancePruebaTercerosResult($balance, $thirdParties);
    }

    /**
     * The legacy query, for every account at once. It left the date each
     * third party goes by to the database (ORDER BY on a column it does not
     * group by); here it is the date of its first voucher in the account,
     * and those on the same date follow their document.
     *
     * The accounts are asked for as a range, and the ones that are not in
     * the report skipped: with a list of them the database takes ten times
     * as long over a whole year.
     *
     * @param  list<string>  $accounts  all of the same length, in order
     * @return array<array-key, list<BalancePruebaTercerosEntry>> by account
     */
    private function thirdParties(array $accounts, BalancePruebaCriteria $criteria): array
    {
        if ($accounts === []) {
            return [];
        }

        $costCenters = array_values(array_filter($criteria->costCenters, fn (string $costCenter): bool => $costCenter !== ''));
        $costCenterFilter = $costCenters === []
            ? ''
            : 'AND ('.implode(' OR ', array_fill(0, count($costCenters), 'det.centrocosto LIKE ?')).')';

        $rows = Query::select(
            $this->entity,
            "SELECT det.cuenta AS cuenta, det.tercero AS tercero, SUM(det.valdebito) AS debito, SUM(det.valcredito) AS credito
               FROM comprobante_cab cab, comprobante_det det
              WHERE det.cuenta BETWEEN ? AND ? AND LENGTH(RTRIM(det.cuenta)) = ? AND cab.fecha BETWEEN ? AND ?
                AND det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
                AND cab.estado = '1' AND cab.tipo_comp <> '102' AND cab.tipo_comp <> '103' AND cab.tipo_comp <> '101'
                AND det.cuenta <> '' {$costCenterFilter}
              GROUP BY det.cuenta, det.tercero
              ORDER BY MIN(cab.fecha) ASC, det.tercero ASC",
            [$accounts[0], $accounts[array_key_last($accounts)], strlen($accounts[0]), $criteria->dateFrom, $criteria->dateTo, ...$costCenters],
        );

        $names = new LegacyNames($this->entity);
        $names->preload([], array_column($rows, 'tercero'));

        $thirdParties = array_fill_keys($accounts, []);
        foreach ($rows as $row) {
            // Some accounts are stored with a trailing blank, which the database ignores.
            $account = rtrim((string) $row['cuenta']);
            if (! isset($thirdParties[$account])) {
                continue;
            }
            $thirdParties[$account][] = new BalancePruebaTercerosEntry(
                (string) $row['tercero'],
                $names->thirdParty((string) $row['tercero']),
                (float) $row['debito'],
                (float) $row['credito'],
            );
        }

        return $thirdParties;
    }
}
