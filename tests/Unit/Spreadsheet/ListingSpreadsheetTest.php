<?php

declare(strict_types=1);

namespace Tests\Unit\Spreadsheet;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class ListingSpreadsheetTest extends TestCase
{
    private const array COLUMNS = [
        ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Comprobante', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Consecutivo', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
        ['title' => 'Detalle', 'width' => 40],
        ['title' => 'Valor', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Variación', 'width' => 10, 'type' => ListingSpreadsheet::PERCENT],
    ];

    public function test_a_long_entity_name_takes_two_lines_in_a_taller_row(): void
    {
        $name = 'INSTITUTO MUNICIPAL DE DEPORTE, RECREACIÓN, CULTURA Y TURISMO DE PUERTO LÓPEZ';
        $sheet = (new ListingSpreadsheet(new Issuer($name, '1'), 'Listado', '', self::COLUMNS, [], ''))->build()->getActiveSheet();

        $this->assertSame("INSTITUTO MUNICIPAL DE DEPORTE, RECREACIÓN,\nCULTURA Y TURISMO DE PUERTO LÓPEZ", $sheet->getCell('B1')->getValue());
        $this->assertTrue($sheet->getStyle('B1')->getAlignment()->getWrapText());
        $this->assertSame(38.0, $sheet->getRowDimension(1)->getRowHeight());

        $wide = [...self::COLUMNS, ['title' => 'Nota', 'width' => 90]];
        $sheet = (new ListingSpreadsheet(new Issuer($name, '1'), 'Listado', '', $wide, [], ''))->build()->getActiveSheet();
        $this->assertSame($name, $sheet->getCell('B1')->getValue());
    }

    public function test_the_sheet_lists_the_rows_under_the_entity_and_the_filters(): void
    {
        $rows = [
            ListingSpreadsheet::row(['Cuenta 1105 - Caja'], ListingSpreadsheet::GROUP),
            ListingSpreadsheet::row(['2026-03-15', '0045', '17', 'Pago', '1000.5', 0.25]),
            ListingSpreadsheet::row(['16/03/2026', '0046', 'A-1', 'Anulado', 20, null], ListingSpreadsheet::MUTED),
            ListingSpreadsheet::row(['', '', '', 'Total cuenta', 1020.5, ''], ListingSpreadsheet::SUBTOTAL),
        ];

        $sheet = (new ListingSpreadsheet(
            new Issuer('Municipio', '800'),
            'Comprobantes anulados',
            'Del 01/01/2026 al 31/03/2026',
            self::COLUMNS,
            $rows,
            '12/12/2026 09:00',
            totals: ['label' => 'TOTAL', 'values' => [4 => 1020.5]],
            notes: ['1 comprobante anulado'],
            sheetName: 'Anulados',
        ))->build()->getActiveSheet();

        $this->assertSame('Anulados', $sheet->getTitle());
        $this->assertSame('Municipio', $sheet->getCell('B1')->getValue());
        $this->assertSame('NIT 800', $sheet->getCell('B2')->getValue());
        $this->assertSame('COMPROBANTES ANULADOS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Fecha', 'Comprobante', 'Consecutivo', 'Detalle', 'Valor', 'Variación'], $sheet->rangeToArray('A6:F6', null, false, false)[0]);

        $this->assertSame('Cuenta 1105 - Caja', $sheet->getCell('A7')->getValue());
        $this->assertTrue($sheet->getCell('A7')->isMergeRangeValueCell());
        $this->assertSame(['15/03/2026', '0045', '17', 'Pago', '1,000.50', '25.00 %'], $sheet->rangeToArray('A8:F8', null, true, true)[0]);
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B8')->getDataType());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('C8')->getDataType());
        $this->assertSame('16/03/2026', $sheet->getCell('A9')->getFormattedValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C9')->getDataType());
        $this->assertSame('64748B', $sheet->getStyle('D9')->getFont()->getColor()->getRGB());
        $this->assertTrue($sheet->getStyle('D10')->getFont()->getBold());
        $this->assertNull($sheet->getCell('F9')->getValue());

        $this->assertSame('TOTAL', $sheet->getCell('A11')->getValue());
        $this->assertSame('A11:D11', $sheet->getCell('A11')->getMergeRange());
        $this->assertSame(1020.5, $sheet->getCell('E11')->getValue());
        $this->assertSame('1 comprobante anulado', $sheet->getCell('A12')->getValue());
        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('A6:F10', $sheet->getAutoFilter()->getRange());
    }

    public function test_a_bold_row_keeps_its_stripe_and_is_not_a_band(): void
    {
        $rows = [
            ListingSpreadsheet::row(['2026-03-15', '1', '1', 'Mayor', 10, null], ListingSpreadsheet::BOLD),
            ListingSpreadsheet::row(['2026-03-15', '2', '2', 'Auxiliar', 10, null]),
        ];

        $sheet = (new ListingSpreadsheet(new Issuer('Municipio', '800'), 'Listado', '', self::COLUMNS, $rows, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertTrue($sheet->getStyle('D7')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('D8')->getFont()->getBold());
        $this->assertSame(10.0, (float) $sheet->getCell('E7')->getValue());
    }

    public function test_a_row_indents_the_cells_it_names(): void
    {
        $rows = [
            ListingSpreadsheet::row(['2026-03-15', '1', '1', 'Mayor', 10, null], ListingSpreadsheet::BOLD, [3 => 0]),
            ListingSpreadsheet::row(['2026-03-15', '2', '2', 'Auxiliar', 10, null], '', [3 => 2]),
        ];

        $sheet = (new ListingSpreadsheet(new Issuer('Municipio', '800'), 'Listado', '', self::COLUMNS, $rows, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertArrayNotHasKey('indents', $rows[0], 'A level of zero is no indentation.');
        $this->assertSame(0, $sheet->getStyle('D7')->getAlignment()->getIndent());
        $this->assertSame(2, $sheet->getStyle('D8')->getAlignment()->getIndent());
        $this->assertSame(0, $sheet->getStyle('C8')->getAlignment()->getIndent());
    }

    public function test_an_empty_listing_keeps_its_heading_and_totals(): void
    {
        $sheet = (new ListingSpreadsheet(new Issuer('Municipio', '800'), 'Listado', '', self::COLUMNS, [], '12/12/2026 09:00', totals: ['label' => 'TOTAL', 'values' => [4 => 0]]))->build()->getActiveSheet();

        $this->assertSame('Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
        $this->assertSame('', $sheet->getAutoFilter()->getRange());
    }
}
