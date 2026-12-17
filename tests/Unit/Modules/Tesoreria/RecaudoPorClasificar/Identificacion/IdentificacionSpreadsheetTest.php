<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use App\Pdf\Issuer;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSearch;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSpreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class IdentificacionSpreadsheetTest extends TestCase
{
    public function test_it_heads_the_sheet_with_the_entity_the_title_and_the_filters(): void
    {
        $sheet = $this->spreadsheet()->getActiveSheet();

        $this->assertSame('Ingresos identificados', $sheet->getTitle());
        $this->assertSame('MUNICIPIO', $sheet->getCell('B1')->getValue());
        $this->assertSame('INGRESOS IDENTIFICADOS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Número', 'Recaudo', 'Concepto', 'Fecha', 'Documento', 'Contribuyente', 'Valor', 'Estado'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertSame('A7', $sheet->getFreezePane());
    }

    public function test_the_filters_are_listed_as_searched(): void
    {
        $label = fn (IdentificacionSearch $search): string => (new IdentificacionSpreadsheet(new Issuer('M', '1'), $search, [], ''))->filterLabel();

        $this->assertSame('Número: 12   ·   Concepto: NUBE   ·   Desde 01/03/2026', $label(new IdentificacionSearch('12', 'NUBE', '2026-03-01')));
        $this->assertSame('Sin filtros', $label(new IdentificacionSearch()));
        // An end date alone filtered nothing.
        $this->assertSame('Sin filtros', $label(new IdentificacionSearch(dateTo: '2026-03-31')));
    }

    public function test_each_identification_is_a_row_with_its_real_status_and_its_collection(): void
    {
        $sheet = $this->spreadsheet()->getActiveSheet();

        $this->assertSame(
            ['6', '4', 'APORTES MARZO', '20/03/2026', '900', 'ANA PEREZ', '1,500.50', 'Activo'],
            $sheet->rangeToArray('A7:H7', null, false, true)[0],
        );
        $this->assertSame(['Anulado', 'Reversado'], [$sheet->getCell('H8')->getValue(), $sheet->getCell('H9')->getValue()]);
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('D7')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('E7')->getDataType());
    }

    public function test_the_annulled_and_reversed_rows_are_grey_and_out_of_the_total(): void
    {
        $sheet = $this->spreadsheet()->getActiveSheet();

        $this->assertSame('1E293B', $sheet->getStyle('A7')->getFont()->getColor()->getRGB());
        $this->assertSame('64748B', $sheet->getStyle('A8')->getFont()->getColor()->getRGB());
        $this->assertSame('64748B', $sheet->getStyle('A9')->getFont()->getColor()->getRGB());
        $this->assertSame('TOTAL 1 INGRESO', $sheet->getCell('A10')->getValue());
        $this->assertSame(1500.5, $sheet->getCell('G10')->getValue());
        $this->assertSame('2 ingresos anulados o reversados, fuera del total', $sheet->getCell('A11')->getValue());
    }

    public function test_without_identifications_the_total_is_zero(): void
    {
        $sheet = (new IdentificacionSpreadsheet(new Issuer('M', '1'), new IdentificacionSearch('7'), [], ''))->build()->getActiveSheet();

        $this->assertSame('TOTAL 0 INGRESOS', $sheet->getCell('A7')->getValue());
        $this->assertSame(0.0, $sheet->getCell('G7')->getValue());
    }

    private function spreadsheet(): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $rows = [
            ['number' => '6', 'collection' => '4', 'date' => '2026-03-20', 'concept' => 'APORTES MARZO', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'value' => 1500.5, 'status' => 'S'],
            ['number' => '4', 'collection' => '3', 'date' => '2026-03-05', 'concept' => 'NUBE', 'third_party' => '800', 'third_party_name' => 'LUIS GOMEZ', 'value' => 10.0, 'status' => 'N'],
            ['number' => '3', 'collection' => '2', 'date' => '2026-03-02', 'concept' => 'NUBE', 'third_party' => '800', 'third_party_name' => 'LUIS GOMEZ', 'value' => 20.0, 'status' => 'R'],
        ];

        return (new IdentificacionSpreadsheet(
            new Issuer('MUNICIPIO', '800123-1'),
            new IdentificacionSearch('', '', '2026-03-01', '2026-03-31'),
            $rows,
            '12/12/2026 10:30',
        ))->build();
    }
}
