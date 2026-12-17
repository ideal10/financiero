<?php

declare(strict_types=1);

namespace Modules\Presupuesto;

/**
 * The budget breakdown ("Discriminación presupuestal") tables shared by the
 * budget documents: one for operating lines, with each level of their CCPET
 * account, and one for investment lines, with their programmatic chain.
 * For DocumentPdf subclasses.
 */
trait DiscriminacionPresupuestalTables
{
    /**
     * @param  list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>  $lines
     */
    protected function operatingBreakdown(array $lines, float $keepAfter = 0.0): void
    {
        if ($lines === []) {
            return;
        }

        $this->sectionTitle('Discriminación presupuestal');
        $this->table(
            [
                ['label' => 'Tipo presupuesto', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'Tipo gasto', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'División gasto', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'Subdivisión gasto', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'CCPET', 'width' => 28.0, 'align' => 'L'],
                ['label' => 'CPC', 'width' => 22.0, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => $this->contentWidth() - 170.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 24.0, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['budgetType'],
                $line['expenseType'],
                $line['expenseDivision'],
                $line['expenseSubdivision'],
                $line['account'],
                $line['cpc'],
                $line['source'],
                $this->money($line['value']),
            ], $lines),
            null,
            6.5,
            $keepAfter,
        );
    }

    /**
     * @param  list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>  $lines
     */
    protected function investmentBreakdown(array $lines, float $keepAfter = 0.0): void
    {
        if ($lines === []) {
            return;
        }

        $this->sectionTitle('Discriminación presupuestal');
        $this->table(
            [
                ['label' => 'Sector', 'width' => 18.0, 'align' => 'L'],
                ['label' => 'Programa', 'width' => 18.0, 'align' => 'L'],
                ['label' => 'Subprograma', 'width' => 18.0, 'align' => 'L'],
                ['label' => 'Producto', 'width' => 17.0, 'align' => 'L'],
                ['label' => 'Indicador', 'width' => 17.0, 'align' => 'L'],
                ['label' => 'BPIN', 'width' => 28.0, 'align' => 'L'],
                ['label' => 'Meta', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => 18.0, 'align' => 'L'],
                ['label' => 'CCPET', 'width' => $this->contentWidth() - 178.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => 20.0, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['sector'],
                $line['program'],
                $line['subprogram'],
                $line['product'],
                $line['indicator'],
                $line['bpin'],
                $line['goal'],
                $line['source'],
                $line['account'],
                $this->money($line['value']),
            ], $lines),
            null,
            6.0,
            $keepAfter,
        );
    }
}
