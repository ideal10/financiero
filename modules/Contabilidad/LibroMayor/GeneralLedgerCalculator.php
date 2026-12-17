<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

use Modules\Contabilidad\BalancePrueba\Amount;
use Modules\Contabilidad\BalancePrueba\TrialBalanceCalculator;
use App\Query;
use mysqli;

/**
 * Computes the Libro mayor y balances exactly as the legacy
 * cont-mayorybalance.php did, including its quirks, which are kept on
 * purpose (see docs/es/libros-oficiales.md):
 *
 * - the month's movements leave out the voucher types 7, 100 to 104 and,
 *   without Cierre, 13; type 19 counts;
 * - the opening balance is every opening voucher (type 102, or 7 when the
 *   entity has no type 102), whatever its date, plus the movements from
 *   2018-01-01 to the day before the month, which include types 13 and 19;
 *   its debits and credits are kept apart, not netted;
 * - without Consolidado, the cost centers of other entities
 *   (`centrocosto.entidad = 'N'`) are left out of the month's movements and
 *   of the earlier ones, but not of the opening vouchers;
 * - the cost center is matched anywhere in the line's cost center
 *   (`LIKE '%01%'`), and Consolidado ignores it;
 * - only lines with a debit or a credit above zero count;
 * - an account outside the active chart at the report's level is shown only
 *   when it has both movements in the month and an opening balance (the
 *   legacy temporary table refused its row otherwise), though its amounts
 *   always add up into its parents;
 * - an account whose name has an apostrophe is not shown (it broke the
 *   INSERT into that table), and names are cut to 100 characters;
 * - amounts the legacy screen computed in PHP keep 14 significant digits.
 */
final class GeneralLedgerCalculator
{
    /** The movements before this day never count (a fixed date in the legacy screen). */
    public const string LEDGER_START = '2018-01-01';

    /** The account range the legacy screen always used, compared as text. */
    private const string FIRST_ACCOUNT = '1';

    private const string LAST_ACCOUNT = '99999999999';

    /** The legacy temporary table kept account names in a VARCHAR(100). */
    private const int NAME_LENGTH = 100;

    private const string JOIN = 'FROM comprobante_det, comprobante_cab
                               WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                                 AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                                 AND comprobante_cab.estado = 1
                                 AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0)';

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

    public function calculate(GeneralLedgerCriteria $criteria): GeneralLedgerResult
    {
        $digitsByPosition = array_values($this->levels());
        $digits = $digitsByPosition[$criteria->level - 1] ?? 1;

        /** @var array<array-key, GeneralLedgerBalance> $balances */
        $balances = [];
        foreach (Query::select($this->entity, "SELECT DISTINCT cuenta FROM cuentasnicsp WHERE estado = 'S' AND LENGTH(cuenta) = ? ORDER BY cuenta", [$digits]) as $row) {
            $balances[(string) $row['cuenta']] = GeneralLedgerBalance::zero((string) $row['cuenta']);
        }

        $account = "SUBSTR(comprobante_det.cuenta, 1, {$digits})";
        $range = "AND {$account} >= ? AND {$account} <= ?";
        $costCenter = '%'.$criteria->costCenterFilter().'%';
        [$otherEntitiesFilter, $otherEntities] = $criteria->consolidated ? ['', []] : $this->otherEntitiesFilter();
        $closingFilter = $criteria->includeClosing ? '' : 'AND comprobante_det.tipo_comp <> 13';
        $columns = "{$account} AS cuenta, SUM(comprobante_det.valdebito) AS debito, SUM(comprobante_det.valcredito) AS credito";

        $movements = Query::select(
            $this->entity,
            "SELECT {$columns} ".self::JOIN."
                {$range}
                AND comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp NOT IN (7, 102, 100, 101, 103, 104) {$otherEntitiesFilter} {$closingFilter}
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY {$account} ORDER BY comprobante_det.cuenta",
            [self::FIRST_ACCOUNT, self::LAST_ACCOUNT, $criteria->dateFrom(), $criteria->dateTo(), ...$otherEntities, $costCenter],
        );
        foreach ($movements as $row) {
            $balance = $balances[(string) $row['cuenta']] ??= new GeneralLedgerBalance((string) $row['cuenta']);
            $balance->debits = $balance->debits->add((float) $row['debito'], false);
            $balance->credits = $balance->credits->add((float) $row['credito'], false);
        }

        $opening = Query::select(
            $this->entity,
            "SELECT {$columns} ".self::JOIN."
                AND comprobante_det.tipo_comp = ?
                AND comprobante_det.centrocosto LIKE ?
                {$range}
              GROUP BY {$account} ORDER BY comprobante_det.cuenta",
            [$this->openingVoucherType(), $costCenter, self::FIRST_ACCOUNT, self::LAST_ACCOUNT],
        );
        foreach ($opening as $row) {
            $balance = $balances[(string) $row['cuenta']] ??= new GeneralLedgerBalance((string) $row['cuenta']);
            $balance->openingDebits = $balance->openingDebits->add((float) $row['debito'], false);
            $balance->openingCredits = $balance->openingCredits->add((float) $row['credito'], false);
        }

        if ($criteria->dayBefore() >= self::LEDGER_START) {
            $prior = Query::select(
                $this->entity,
                "SELECT {$columns} ".self::JOIN."
                    AND comprobante_det.tipo_comp NOT IN (100, 101, 103, 102, 104, 7)
                    AND comprobante_det.cuenta <> ''
                    {$range} {$otherEntitiesFilter}
                    AND comprobante_cab.fecha BETWEEN ? AND ?
                    AND comprobante_det.centrocosto LIKE ?
                  GROUP BY {$account} ORDER BY comprobante_det.cuenta",
                [self::FIRST_ACCOUNT, self::LAST_ACCOUNT, ...$otherEntities, self::LEDGER_START, $criteria->dayBefore(), $costCenter],
            );
            foreach ($prior as $row) {
                $balance = $balances[(string) $row['cuenta']] ??= new GeneralLedgerBalance((string) $row['cuenta']);
                $balance->openingDebits = $balance->openingDebits->add((float) $row['debito'], true);
                $balance->openingCredits = $balance->openingCredits->add((float) $row['credito'], true);
            }
        }

        $balances = $this->rollUp($balances, array_slice($digitsByPosition, 0, max(0, $criteria->level - 1)));

        return $this->result($balances, $digits);
    }

    /**
     * Adds every account into its parents at the levels above the report's,
     * one level at a time, as the legacy screen did: each pass sees the
     * accounts that existed when it started, and an account as long as the
     * level adds into itself.
     *
     * @param  array<array-key, GeneralLedgerBalance>  $balances
     * @param  list<int>  $parentDigits
     * @return array<array-key, GeneralLedgerBalance>
     */
    private function rollUp(array $balances, array $parentDigits): array
    {
        foreach ($parentDigits as $length) {
            foreach (array_keys($balances) as $key) {
                $child = $balances[$key];
                if (strlen($child->code) < $length) {
                    continue;
                }
                $parentCode = substr($child->code, 0, $length);
                $parent = $balances[$parentCode] ??= GeneralLedgerBalance::zero($parentCode);
                $amounts = [$child->openingDebits->value(), $child->openingCredits->value(), $child->debits->value(), $child->credits->value()];
                $parent->openingDebits = $parent->openingDebits->add($amounts[0], true);
                $parent->openingCredits = $parent->openingCredits->add($amounts[1], true);
                $parent->debits = $parent->debits->add($amounts[2], true);
                $parent->credits = $parent->credits->add($amounts[3], true);
            }
        }

        return $balances;
    }

    /**
     * @param  array<array-key, GeneralLedgerBalance>  $balances
     */
    private function result(array $balances, int $digits): GeneralLedgerResult
    {
        $balances = array_filter($balances, fn (GeneralLedgerBalance $balance): bool => $balance->isShown());
        $names = $this->accountNames(array_map(fn (GeneralLedgerBalance $balance): string => $balance->code, array_values($balances)));

        $lines = [];
        foreach ($balances as $balance) {
            $name = $names[$balance->code] ?? '';
            if (str_contains($name, "'")) {
                continue;
            }
            $closing = $balance->openingDebits->value() - $balance->openingCredits->value() + $balance->debits->value() - $balance->credits->value();
            $lines[] = new GeneralLedgerLine(
                $balance->code,
                mb_substr($name, 0, self::NAME_LENGTH),
                $balance->openingDebits->stored(),
                $balance->openingCredits->stored(),
                $balance->debits->stored(),
                $balance->credits->stored(),
                $closing < 0 ? 0.0 : Amount::computed($closing)->stored(),
                $closing < 0 ? Amount::computed($closing * -1)->stored() : 0.0,
                strlen($balance->code) === $digits,
            );
        }
        usort($lines, fn (GeneralLedgerLine $a, GeneralLedgerLine $b): int => strcmp($a->accountCode, $b->accountCode));

        return GeneralLedgerResult::fromLines($lines);
    }

    /**
     * The opening vouchers' type: 102 when the entity has it, 7 otherwise.
     */
    private function openingVoucherType(): int
    {
        return Query::select($this->entity, 'SELECT codigo FROM tipo_comprobante WHERE codigo = 102') === [] ? 7 : 102;
    }

    /**
     * The names as the legacy `existecuentanicsp()` gave them: from the NICSP
     * chart, whatever the account's type or status.
     *
     * @param  list<string>  $codes
     * @return array<string, string>
     */
    private function accountNames(array $codes): array
    {
        $names = [];
        foreach (array_chunk($codes, 500) as $chunk) {
            $rows = Query::select(
                $this->entity,
                'SELECT cuenta, nombre FROM cuentasnicsp WHERE cuenta IN ('.implode(', ', array_fill(0, count($chunk), '?')).')',
                $chunk,
            );
            foreach ($rows as $row) {
                $names[(string) $row['cuenta']] = (string) $row['nombre'];
            }
        }

        return $names;
    }

    /**
     * The cost centers of other entities.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function otherEntitiesFilter(): array
    {
        $codes = array_map(
            fn (array $row): string => (string) $row['id_cc'],
            Query::select($this->entity, "SELECT id_cc FROM centrocosto WHERE entidad = 'N'"),
        );

        return [implode(' ', array_fill(0, count($codes), 'AND comprobante_det.centrocosto <> ?')), $codes];
    }
}
