<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use App\Pdf\Issuer;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificationReportFilters;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificationReportRow;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificationReportSpreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

final class IdentificationReportSpreadsheetTest extends TestCase
{
    public function test_it_heads_the_sheet_with_the_entity_the_title_and_the_filters(): void
    {
        $sheet = $this->spreadsheet()->getActiveSheet();

        $this->assertSame('Recaudos por clasificar', $sheet->getTitle());
        $this->assertSame('MUNICIPIO', $sheet->getCell('B1')->getValue());
        $this->assertSame('REPORTE DE RECAUDOS POR CLASIFICAR', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Estado: Identificado   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Comprobante', 'Concepto', 'Tercero', 'Cuenta bancaria', 'Fecha', 'Valor', 'Estado'],
            $sheet->rangeToArray('A6:G6', null, false, false)[0],
        );
        $this->assertSame('A7', $sheet->getFreezePane());
    }

    public function test_the_filters_are_listed_as_given(): void
    {
        $label = fn (IdentificationReportFilters $filters): string => (new IdentificationReportSpreadsheet(new Issuer('M', '1'), $filters, [], ''))->filterLabel();

        $this->assertSame('Desde 01/03/2026   ·   Estado: Por identificar', $label(new IdentificationReportFilters('2026-03-01', status: 'S')));
        $this->assertSame('Hasta 31/03/2026', $label(new IdentificationReportFilters(dateTo: '2026-03-31')));
        $this->assertSame('Estado: N', $label(new IdentificationReportFilters(status: 'N')));
        $this->assertSame('Sin filtros', $label(new IdentificationReportFilters()));
    }

    public function test_each_collection_is_a_row_with_its_status_text(): void
    {
        $sheet = $this->spreadsheet()->getActiveSheet();

        $this->assertSame(
            ['6', 'APORTES MARZO', '900 - ANA PEREZ', '123-45', '20/03/2026', '1,500.50', 'POR IDENTIFICAR'],
            $sheet->rangeToArray('A7:G7', null, false, true)[0],
        );
        $this->assertSame('IDENTIFICADO: 21', $sheet->getCell('G8')->getValue());
        $this->assertSame('IDENTIFICADO: ', $sheet->getCell('G9')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('A7')->getDataType());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('F7')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('D7')->getDataType());
    }

    public function test_the_total_adds_every_row(): void
    {
        $sheet = $this->spreadsheet()->getActiveSheet();

        $this->assertSame('TOTAL 3 RECAUDOS', $sheet->getCell('A10')->getValue());
        $this->assertEqualsWithDelta(1530.5, $sheet->getCell('F10')->getValue(), 0.0001);
    }

    public function test_without_collections_the_total_is_zero(): void
    {
        $sheet = (new IdentificationReportSpreadsheet(new Issuer('M', '1'), new IdentificationReportFilters(), [], ''))->build()->getActiveSheet();

        $this->assertSame('TOTAL 0 RECAUDOS', $sheet->getCell('A7')->getValue());
        $this->assertSame(0.0, $sheet->getCell('F7')->getValue());
    }

    private function spreadsheet(): Spreadsheet
    {
        $rows = [
            new IdentificationReportRow('6', 'APORTES MARZO', '900', 'ANA PEREZ', '123-45', '2026-03-20', 1500.5, 'S', null),
            new IdentificationReportRow('5', 'NUBE', '800', 'LUIS GOMEZ', '123-45', '2026-03-05', 10.0, 'I', '21'),
            new IdentificationReportRow('4', 'NUBE', '800', 'LUIS GOMEZ', '123-45', '2026-03-02', 20.0, 'N', null),
        ];

        return (new IdentificationReportSpreadsheet(
            new Issuer('MUNICIPIO', '800123-1'),
            new IdentificationReportFilters('2026-03-01', '2026-03-31', 'I'),
            $rows,
            '12/12/2026 10:30',
        ))->build();
    }
}
