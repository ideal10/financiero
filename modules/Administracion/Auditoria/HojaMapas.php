<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Pdf\Palette;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * La hoja de los mapas de actividad del Excel: las casillas son celdas, con su
 * cantidad y el color de su nivel.
 */
final class HojaMapas
{
    public const string NOMBRE = 'Mapas de actividad';

    /** Lo que ocupa cada nivel en la leyenda, en columnas. */
    private const int LEGEND_COLUMNS = 4;

    private int $row = 4;

    /** @var array<string, int> color => el estilo ya creado de sus casillas: hacerlo en cada una es muy lento */
    private array $styles = [];

    private function __construct(private readonly Worksheet $sheet)
    {
    }

    /**
     * @param  array{horas: list<list<int>>, fechas: array{desde: string, hasta: string, dias: array<string, array{total: int, acciones: array<string, int>}>}|null}  $maps
     */
    public static function write(Worksheet $sheet, array $maps): void
    {
        $sheet->setTitle(self::NOMBRE);
        $sheet->setShowGridlines(false);
        $sheet->getDefaultColumnDimension()->setWidth(5.5);
        $sheet->getColumnDimension('A')->setWidth(12);
        $page = new self($sheet);
        if ($maps['fechas'] !== null) {
            $page->calendar($maps['fechas']);
        }
        $page->hours($maps['horas']);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_LETTER)->setFitToWidth(1)->setFitToHeight(0);
    }

    /**
     * @param  array{desde: string, hasta: string, dias: array<string, array{total: int, acciones: array<string, int>}>}  $dates
     */
    private function calendar(array $dates): void
    {
        $levels = NivelesActividad::balanced(array_column($dates['dias'], 'total'));
        $this->heading('Actividad por día. Cada columna es una semana', $levels);
        foreach (CalendarioActividad::strips($dates['desde'], $dates['hasta']) as $weeks) {
            foreach ($weeks as $week => ['anio' => $year, 'mes' => $month, 'dias' => $days]) {
                $this->label($week + 1, $this->row, $year);
                $this->label($week + 1, $this->row + 1, $month);
                foreach ($days as $day => $date) {
                    if ($date !== null) {
                        $this->square($week + 1, $this->row + 2 + $day, $dates['dias'][$date]['total'] ?? 0, $levels);
                    }
                }
            }
            $this->days($this->row + 2);
            $this->row += 10;
        }
        $this->row++;
    }

    /**
     * @param  list<list<int>>  $hours
     */
    private function hours(array $hours): void
    {
        $levels = NivelesActividad::equal(array_merge(...$hours));
        $this->heading('Actividad por día y hora', $levels);
        foreach (array_keys($hours[0]) as $hour) {
            $this->label($hour + 1, $this->row, sprintf('%02d:00', $hour));
        }
        foreach ($hours as $day => $totals) {
            foreach ($totals as $hour => $total) {
                $this->square($hour + 1, $this->row + 1 + $day, $total, $levels);
            }
        }
        $this->days($this->row + 1);
    }

    private function heading(string $title, NivelesActividad $levels): void
    {
        $this->label(0, $this->row, $title);
        $this->sheet->getStyle("A{$this->row}")->getFont()->setBold(true)->setSize(11)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $this->row++;
        $column = 1;
        foreach ($levels->legend() as $name => $color) {
            $this->fill(self::at($column, $this->row), $color);
            $this->label($column + 1, $this->row, (string) $name);
            $column += self::LEGEND_COLUMNS;
        }
        $this->row += 2;
    }

    private function days(int $row): void
    {
        foreach (TextosAuditoria::DIAS as $day => $name) {
            $this->label(0, $row + $day, $name);
        }
    }

    private function square(int $column, int $row, int $total, NivelesActividad $levels): void
    {
        $cell = self::at($column, $row);
        $color = $levels->color($total);
        $this->sheet->setCellValueExplicit($cell, $total, DataType::TYPE_NUMERIC);
        if (isset($this->styles[$color])) {
            $this->sheet->getCell($cell)->setXfIndex($this->styles[$color]);

            return;
        }
        $this->fill($cell, $color);
        $style = $this->sheet->getStyle($cell);
        // El cero no se escribe: lo dice el gris.
        $style->getNumberFormat()->setFormatCode('#,##0;;');
        $style->getFont()->setSize(8)->getColor()->setRGB(self::hex(Palette::readableOn($color)));
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $this->styles[$color] = $this->sheet->getCell($cell)->getXfIndex();
    }

    private function fill(string $cell, string $color): void
    {
        $style = $this->sheet->getStyle($cell);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(strtoupper(ltrim($color, '#')));
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::WHITE));
    }

    private function label(int $column, int $row, string $text): void
    {
        if ($text !== '') {
            $this->sheet->setCellValueExplicit(self::at($column, $row), $text, DataType::TYPE_STRING);
            $this->sheet->getStyle(self::at($column, $row))->getFont()->setSize(8)->getColor()->setRGB(self::hex(Palette::MUTED));
        }
    }

    /** Las columnas, desde 0. */
    private static function at(int $column, int $row): string
    {
        return Coordinate::stringFromColumnIndex($column + 1).$row;
    }

    /** @param  array{int, int, int}  $rgb */
    private static function hex(array $rgb): string
    {
        return sprintf('%02X%02X%02X', ...$rgb);
    }
}
