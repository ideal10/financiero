<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

/**
 * The budget rows (`pptoingtranppto`) one income line of a transfer
 * collection affects, as RecaudosModel::insertReciboDet() wrote them: one per
 * line of the income's concept that has a budget account, each with the
 * line's whole value (the concept's percentages are not applied), the
 * collection's year, the settlement line's source and budget section, the
 * line's classifier as product or service, CSF or SSF as the settlement says
 * and expense validity 1.
 */
final class AfectacionPresupuestal
{
    /**
     * @param  list<array<string, mixed>>  $incomeLines  see IngresoPresupuestoQuery::latestVigenciaLines()
     * @param  string  $value  the line's decimal text, written as it is
     * @return list<array{account: string, value: string, year: string, source: string, product: string, section: string, medium: string, expenseValidity: int}>
     */
    public static function rows(array $incomeLines, string $value, string $year, string $source, string $section, bool $withFunds): array
    {
        $rows = [];
        foreach ($incomeLines as $line) {
            if ((string) $line['cuentapres'] === '') {
                continue;
            }
            $rows[] = [
                'account' => (string) $line['cuentapres'],
                'value' => $value,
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
