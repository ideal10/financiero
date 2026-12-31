<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Pdf\Palette;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\Axis;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Layout;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * La hoja de gráficas del Excel: cada una, editable, a la izquierda, y a su
 * derecha la tabla de la que sale.
 */
final class HojaGraficas
{
    public const string NOMBRE = 'Gráficas';

    /** Las filas que ocupa una gráfica, y la primera columna de su tabla. */
    private const int CHART_ROWS = 22;

    private const int TABLE = 10;

    /** Las filas que caben en una página impresa: dos gráficas. */
    private const int PAGE_ROWS = 52;

    private int $row = 4;

    /** La primera fila de la página impresa. */
    private int $page = 1;

    private int $charts = 0;

    private function __construct(private readonly Worksheet $sheet)
    {
    }

    /**
     * @param  array<string, mixed>  $charts  GraficasAuditoria::of(), de una búsqueda con registros
     */
    public static function write(Worksheet $sheet, array $charts, int $total): void
    {
        $sheet->setTitle(self::NOMBRE);
        (new self($sheet))->all($charts, $total);
    }

    /**
     * @param  array<string, mixed>  $charts
     */
    private function all(array $charts, int $total): void
    {
        $this->sheet->setShowGridlines(false);
        $this->sheet->getDefaultColumnDimension()->setWidth(12);
        $this->sheet->getColumnDimension(self::column(0))->setWidth(42);

        ['desglose' => $places, 'usuarios' => $users, 'roles' => $roles, 'acciones' => $actions, 'tiempo' => $time] = $charts;
        if ($places !== null) {
            $this->top(TextosAuditoria::breakdownTitle($places), $places['tipo'] === 'modulo' ? 'Módulo' : 'Función', $places, $total);
        }
        $this->top('Acciones por usuario', 'Usuario', $users, $total);
        foreach ($roles as $role) {
            $this->role($role);
        }
        if ($actions !== null) {
            $this->top('Acciones por tipo', 'Acción', $actions, $total);
        }
        $this->block(
            TextosAuditoria::timelineTitle($time['agrupacion']),
            ['Fecha', 'Acciones'],
            array_map(static fn (array $point): array => [$point['etiqueta'], $point['total']], $time['puntos']),
            [TextosAuditoria::COLOR],
            isLine: true,
        );

        $page = $this->sheet->getPageSetup();
        $page->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_LETTER)->setFitToWidth(1)->setFitToHeight(0);
    }

    /**
     * @param  array{cuantos: int, barras: list<array{nombre: string, total: int}>}  $top
     */
    private function top(string $title, string $heading, array $top, int $total): void
    {
        $this->block(
            TextosAuditoria::topTitle($title, $top),
            [$heading, 'Acciones', '% del total'],
            array_map(static fn (array $bar): array => [$bar['nombre'], $bar['total'], $bar['total'] / $total], $top['barras']),
            [TextosAuditoria::COLOR],
        );
        $this->sheet->getStyle(self::column(2).($this->row - self::height(count($top['barras']))).':'.self::column(2).$this->row)->getNumberFormat()->setFormatCode('0.0 %');
    }

    /**
     * @param  array{nombre: string, total: int, cuantas: int, funciones: list<array{nombre: string, total: int, acciones: array<string, int>}>}  $role
     */
    private function role(array $role): void
    {
        $actions = TextosAuditoria::roleActions($role);
        $this->block(
            TextosAuditoria::roleTitle($role),
            ['Función', ...array_keys($actions), 'Total'],
            array_map(static fn (array $function): array => [
                $function['nombre'],
                ...array_map(static fn (string $action): int => $function['acciones'][$action] ?? 0, array_keys($actions)),
                $function['total'],
            ], $role['funciones']),
            array_values($actions),
        );
    }

    /**
     * Una gráfica y su tabla.
     *
     * @param  list<string>  $headings
     * @param  non-empty-list<non-empty-list<string|int|float>>  $rows  el nombre y sus valores
     * @param  non-empty-list<string>  $colors  uno por cada serie, que son las columnas que siguen al nombre
     */
    private function block(string $title, array $headings, array $rows, array $colors, bool $isLine = false): void
    {
        if ($this->row + self::height(count($rows)) - $this->page > self::PAGE_ROWS) {
            $this->sheet->setBreak('A'.($this->row - 1), Worksheet::BREAK_ROW);
            $this->page = $this->row;
        }
        $header = $this->row + 1;
        $first = $header + 1;
        $last = $header + count($rows);
        $this->cell(0, $this->row, $title);
        $this->sheet->getStyle(self::column(0).$this->row)->getFont()->setBold(true)->setSize(11)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        foreach ([$headings, ...$rows] as $index => $cells) {
            foreach ($cells as $column => $value) {
                $this->cell($column, $header + $index, $value);
            }
        }
        $lastColumn = self::column(count($headings) - 1);
        $style = $this->sheet->getStyle(self::column(0)."{$header}:{$lastColumn}{$header}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $body = $this->sheet->getStyle(self::column(0)."{$first}:{$lastColumn}{$last}");
        $body->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::BORDER));
        $this->sheet->getStyle(self::column(1)."{$first}:{$lastColumn}{$last}")->getNumberFormat()->setFormatCode('#,##0');

        $this->chart($title, $header, $rows, $headings, $colors, $isLine);
        $this->row += self::height(count($rows));
    }

    /**
     * @param  list<list<string|int|float>>  $rows
     * @param  list<string>  $headings
     * @param  list<string>  $colors
     */
    private function chart(string $title, int $header, array $rows, array $headings, array $colors, bool $isLine): void
    {
        $count = count($rows);
        $range = static fn (int $column): string => "'".self::NOMBRE."'!$".self::column($column).'$'.($header + 1).':$'.self::column($column).'$'.($header + $count);
        $labels = [];
        $values = [];
        foreach ($colors as $index => $color) {
            $column = $index + 1;
            $labels[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'".self::NOMBRE."'!$".self::column($column).'$'.$header, null, 1, [$headings[$column]]);
            $series = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, $range($column), null, $count, array_column($rows, $column), fillColor: ltrim($color, '#'));
            if ($isLine) {
                $series->setPointMarker('circle')->setPointSize(5)->setLineColorProperties(ltrim($color, '#'));
                $series->getMarkerFillColor()->setColorProperties(ltrim($color, '#'));
                $series->getMarkerBorderColor()->setColorProperties(ltrim($color, '#'));
            }
            $values[] = $series;
        }
        $isStacked = count($colors) > 1;
        $data = new DataSeries(
            $isLine ? DataSeries::TYPE_LINECHART : DataSeries::TYPE_BARCHART,
            match (true) {
                $isLine => DataSeries::GROUPING_STANDARD,
                $isStacked => DataSeries::GROUPING_STACKED,
                default => DataSeries::GROUPING_CLUSTERED,
            },
            array_keys($values),
            $labels,
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, $range(0), null, $count, array_column($rows, 0))],
            $values,
            $isLine ? null : DataSeries::DIRECTION_BAR,
        );
        $categories = new Axis();
        $amounts = new Axis();
        $amounts->setAxisNumberProperties('#,##0');
        if (! $isLine) {
            // La primera fila de la tabla, arriba, y las cantidades abajo.
            $categories->setAxisOrientation(Axis::ORIENTATION_REVERSED);
            $amounts->setAxisOption('horizontal_crosses', 'max');
        }
        $chart = new Chart(
            'grafica'.(++$this->charts),
            new Title($title),
            $isStacked ? new Legend(Legend::POSITION_BOTTOM) : null,
            // En las partidas los números de las partes pequeñas se montarían: van en la tabla.
            new PlotArea($isStacked ? null : (new Layout())->setShowVal(true), [$data]),
            xAxis: $categories,
            yAxis: $amounts,
        );
        $chart->setTopLeftPosition('A'.($this->row + 1));
        $chart->setBottomRightPosition('I'.($this->row + self::CHART_ROWS));
        $this->sheet->addChart($chart);
    }

    private function cell(int $column, int $row, string|int|float $value): void
    {
        $this->sheet->setCellValueExplicit(self::column($column).$row, $value, is_string($value) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC);
    }

    /** Las filas de un bloque: lo más alto entre la gráfica y su tabla, y un espacio. */
    private static function height(int $rows): int
    {
        return max(self::CHART_ROWS, $rows + 2) + 2;
    }

    /** La columna de la tabla, desde 0. */
    private static function column(int $index): string
    {
        return Coordinate::stringFromColumnIndex(self::TABLE + $index);
    }

    /** @param  array{int, int, int}  $rgb */
    private static function hex(array $rgb): string
    {
        return sprintf('%02X%02X%02X', ...$rgb);
    }
}
