<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

/**
 * The budget rows (`pptoingtranppto`) one income line of a transfer
 * collection affects, as RecaudosModel::insertReciboDet() wrote them: one per
 * line of the income that has a budget account, each with its share of the
 * line's value (shares()), the collection's year, the settlement line's source
 * and budget section, the line's classifier as product or service, CSF or SSF
 * as the settlement says and expense validity 1.
 *
 * Deliberate difference: the legacy page wrote the line's whole value on every
 * row and posted it all to the first line's concept, ignoring the
 * percentages of the income (`tesoingresos_det.porcentaje`), which doubled the
 * budget of an income split in two. The percentages are applied now, like in
 * the cash receipts.
 */
final class AfectacionPresupuestal
{
    /**
     * What each line of the income takes of $value, by its percentage: the
     * value itself, as written, when a line has all of it; otherwise rounded
     * to cents, the last line taking what is left so that the shares add up to
     * the value when the percentages add up to 100.
     *
     * @param  list<array<string, mixed>>  $incomeLines  see IngresoPresupuestoQuery::latestVigenciaLines()
     * @param  string  $value  the line's decimal text
     * @return list<string> in the order of $incomeLines
     */
    public static function shares(array $incomeLines, string $value): array
    {
        $shares = [];
        $given = 0.0;
        $percentages = 0.0;
        $last = count($incomeLines) - 1;
        foreach ($incomeLines as $index => $line) {
            $percentage = is_numeric($line['porcentaje'] ?? null) ? (float) $line['porcentaje'] : 0.0;
            $percentages += $percentage;
            if ($percentage === 100.0 && count($incomeLines) === 1) {
                $shares[] = $value;

                continue;
            }
            $share = $index === $last && abs($percentages - 100.0) < 0.005 ? round((float) $value - $given, 2) : round((float) $value * $percentage / 100, 2);
            $given += $share;
            $shares[] = (string) $share;
        }

        return $shares;
    }

    /**
     * @param  list<array<string, mixed>>  $incomeLines  see IngresoPresupuestoQuery::latestVigenciaLines()
     * @param  string  $value  the line's decimal text, written as it is when one line takes all of it
     * @return list<array{account: string, value: string, year: string, source: string, product: string, section: string, medium: string, expenseValidity: int}>
     */
    public static function rows(array $incomeLines, string $value, string $year, string $source, string $section, bool $withFunds): array
    {
        $rows = [];
        $shares = self::shares($incomeLines, $value);
        foreach ($incomeLines as $index => $line) {
            if ((string) $line['cuentapres'] === '') {
                continue;
            }
            $rows[] = [
                'account' => (string) $line['cuentapres'],
                'value' => $shares[$index],
                'year' => $year,
                'source' => $source,
                'product' => (string) $line['cuenta_clasificadora'],
                'section' => $section,
                'medium' => $withFunds ? 'CSF' : 'SSF',
                'expenseValidity' => 1,
            ];
        }

        return $rows;
    }
}
