<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\RecaudoTransferencia\AfectacionPresupuestal;

/**
 * Las filas del presupuesto (`pptosinrecibocajappto`) que afecta un ingreso de
 * la liquidación al recaudarse. La liquidación ya repartió un ingreso
 * compuesto, una línea por cada una de las suyas, así que cada línea afecta
 * solo la cuenta de la suya, con todo su valor. Si la parametrización cambió y
 * no se sabe cuál es, el valor se reparte por los porcentajes.
 *
 * Diferencia a propósito: RecaudosModel::insertReciboDet() escribía el valor
 * completo en cada cuenta del ingreso, de todas sus vigencias.
 */
final class AfectacionRecaudo
{
    private function __construct()
    {
    }

    /**
     * @param  list<array<string, mixed>>  $incomeLines  ver IngresoPresupuestoQuery::latestVigenciaLines()
     * @return list<array{account: string, value: string, year: string, source: string, product: string, section: string, medium: string, expenseValidity: int}>
     */
    public static function rows(array $incomeLines, LiquidacionLine $line, string $year, bool $withFunds): array
    {
        $own = self::lineOf($incomeLines, $line->section, $line->source);

        return AfectacionPresupuestal::rows($own === null ? $incomeLines : [['porcentaje' => '100'] + $own], $line->value, $year, $line->source, $line->section, $withFunds);
    }

    /**
     * La fila de una liquidación vieja, que no tiene la sección o la fuente:
     * toma las que ya tenía el recaudo en esa cuenta. Si la cuenta del ingreso
     * cambió desde entonces, la fuente es la parametrizada en el ingreso y la
     * sección, la única que tenía el recaudo. Null si no se puede saber.
     *
     * @param  array<string, mixed>  $row  una de rows()
     * @param  list<array<string, mixed>>  $incomeLines  con `cuentapres` y `fuente`
     * @param  list<array<string, mixed>>  $storedBudget  ver Recaudo::$budget
     * @param  bool  $hasSection  si la sección de la liquidación existe
     * @return array<string, mixed>|null
     */
    public static function completed(array $row, array $incomeLines, array $storedBudget, bool $hasSection): ?array
    {
        $same = null;
        foreach ($storedBudget as $stored) {
            if ($stored['account'] === $row['account'] && ($row['source'] === '' || $stored['source'] === $row['source'])) {
                $same = $stored;
                break;
            }
        }
        if ($row['source'] === '') {
            $row['source'] = (string) ($same['source'] ?? '');
        }
        if ($row['source'] === '') {
            $row['source'] = (string) (array_column($incomeLines, 'fuente', 'cuentapres')[$row['account']] ?? '');
        }
        if (! $hasSection) {
            $sections = array_values(array_unique(array_column($storedBudget, 'section')));
            $row['section'] = (string) ($same['section'] ?? (count($sections) === 1 ? $sections[0] : ''));
        }

        return $row['source'] === '' || $row['section'] === '' ? null : $row;
    }

    /**
     * La línea del ingreso con esa sección y esa fuente; si no hay, la de la
     * fuente o la única que tiene.
     *
     * @param  list<array<string, mixed>>  $incomeLines  con `fuente` y `seccion`
     * @return array<string, mixed>|null
     */
    public static function lineOf(array $incomeLines, string $section, string $source): ?array
    {
        if (count($incomeLines) === 1) {
            return $incomeLines[0];
        }
        $sameSource = array_values(array_filter($incomeLines, static fn (array $line): bool => (string) $line['fuente'] === $source));
        foreach ($sameSource as $line) {
            if ((string) $line['seccion'] === $section) {
                return $line;
            }
        }

        return $sameSource[0] ?? null;
    }
}
