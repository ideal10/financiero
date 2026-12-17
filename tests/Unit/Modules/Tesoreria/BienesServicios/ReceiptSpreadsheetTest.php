<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Pdf\Issuer;
use Modules\Tesoreria\BienesServicios\ReceiptSearch;
use Modules\Tesoreria\BienesServicios\ReceiptSpreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class ReceiptSpreadsheetTest extends TestCase
{
    public function test_it_heads_the_sheet_with_the_entity_the_title_and_the_period(): void
    {
        $sheet = $this->sheet();

        $this->assertSame('MUNICIPIO', $sheet->getCell('B1')->getValue());
        $this->assertSame('INGRESOS BIENES Y SERVICIOS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['No recibo', 'No liquidación', 'Fecha', 'Concepto', 'Documento', 'Contribuyente', 'Valor', 'Estado'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('A6:H8', $sheet->getAutoFilter()->getRange());
    }

    public function test_the_number_the_concept_or_the_document_replace_the_period(): void
    {
        $label = fn (ReceiptSearch $search): string => (new ReceiptSpreadsheet(new Issuer('M', '1'), $search, [], ''))->filterLabel();

        $this->assertSame('Recibo: 12', $label(new ReceiptSearch('12', '', '', '2026-01-01', '2026-01-31')));
        $this->assertSame('Concepto: NUBE', $label(new ReceiptSearch('', 'NUBE')));
        $this->assertSame('Documento: 0900', $label(new ReceiptSearch('', '', '0900')));
        $this->assertSame('Sin filtros', $label(new ReceiptSearch()));
    }

    public function test_each_receipt_is_a_row_and_the_annulled_ones_are_grey(): void
    {
        $sheet = $this->sheet();

        $this->assertSame(
            ['5', '31', '20/03/2026', 'VENTA SOFTWARE', '0900', 'ANA PEREZ', '1,690.00', 'Activo'],
            $sheet->rangeToArray('A7:H7', null, false, true)[0],
        );
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('C7')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('E7')->getDataType());
        $this->assertSame('Anulado', $sheet->getCell('H8')->getValue());
        $this->assertSame('64748B', $sheet->getStyle('A8')->getFont()->getColor()->getRGB());
        $this->assertSame('1E293B', $sheet->getStyle('A7')->getFont()->getColor()->getRGB());
    }

    public function test_the_total_leaves_out_the_annulled_receipts(): void
    {
        $sheet = $this->sheet();

        $this->assertSame('TOTAL 1 RECIBO', $sheet->getCell('A9')->getValue());
        $this->assertSame(1690.0, $sheet->getCell('G9')->getValue());
        $this->assertSame('1 recibo anulado o reversado, fuera del total', $sheet->getCell('A10')->getValue());
    }

    public function test_without_receipts_the_total_is_zero(): void
    {
        $sheet = (new ReceiptSpreadsheet(new Issuer('M', '1'), new ReceiptSearch('7'), [], ''))->build()->getActiveSheet();

        $this->assertSame('TOTAL 0 RECIBOS', $sheet->getCell('A7')->getValue());
        $this->assertSame(0.0, $sheet->getCell('G7')->getValue());
        $this->assertNull($sheet->getCell('A8')->getValue());
        $this->assertSame('', $sheet->getAutoFilter()->getRange());
    }

    private function sheet(): Worksheet
    {
        $rows = [
            ['number' => '5', 'settlement' => '31', 'date' => '2026-03-20', 'concept' => 'VENTA SOFTWARE', 'third_party' => '0900', 'third_party_name' => 'ANA PEREZ', 'value' => 1690.0, 'status' => 'S'],
            ['number' => '4', 'settlement' => '30', 'date' => '2026-03-05', 'concept' => 'NUBE', 'third_party' => '800', 'third_party_name' => 'LUIS GOMEZ', 'value' => 10.0, 'status' => 'N'],
        ];

        return (new ReceiptSpreadsheet(
            new Issuer('MUNICIPIO', '800123-1'),
            new ReceiptSearch('', '', '', '2026-03-01', '2026-03-31'),
            $rows,
            '12/12/2026 10:30',
        ))->build()->getActiveSheet();
    }
}
