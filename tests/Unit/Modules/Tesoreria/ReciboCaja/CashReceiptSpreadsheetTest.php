<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use App\Pdf\Issuer;
use Modules\Tesoreria\ReciboCaja\Anulacion\AnnulmentSearch;
use Modules\Tesoreria\ReciboCaja\CashReceiptSearch;
use Modules\Tesoreria\ReciboCaja\CashReceiptSpreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class CashReceiptSpreadsheetTest extends TestCase
{
    public function test_it_heads_the_sheet_with_the_entity_the_title_and_the_filters(): void
    {
        $sheet = $this->sheet();

        $this->assertSame('MUNICIPIO', $sheet->getCell('B1')->getValue());
        $this->assertSame('RECIBOS DE CAJA', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Tipo: Predial   ·   Generado el 11/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Recibo', 'Fecha', 'Tipo', 'Documento', 'Contribuyente', 'Dirección', 'Concepto', 'Valor', 'N° liquidación', 'Estado'],
            $sheet->rangeToArray('A6:J6')[0],
        );
        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('A6:J9', $sheet->getAutoFilter()->getRange());
    }

    public function test_the_number_alone_and_no_filter_are_described(): void
    {
        $this->assertSame('Recibo: 12', (new CashReceiptSpreadsheet(new Issuer('M', '1'), new CashReceiptSearch('12'), [], ''))->filterLabel());
        $this->assertSame('Sin filtros', (new CashReceiptSpreadsheet(new Issuer('M', '1'), new CashReceiptSearch(dateFrom: '2026-01-01'), [], ''))->filterLabel());
    }

    public function test_the_annulment_screen_titles_the_sheet_and_describes_its_own_filters(): void
    {
        $sheet = (new CashReceiptSpreadsheet(new Issuer('M', '1'), new AnnulmentSearch('', 'Arriendo'), [], '11/12/2026 10:30', title: 'ANULAR RECIBOS DE CAJA'))->build()->getActiveSheet();

        $this->assertSame('ANULAR RECIBOS DE CAJA', $sheet->getCell('B3')->getValue());
        $this->assertSame('Concepto: Arriendo   ·   Generado el 11/12/2026 10:30', $sheet->getCell('B4')->getValue());
    }

    public function test_each_receipt_is_a_row_with_its_address_real_dates_and_amounts(): void
    {
        $sheet = $this->sheet();

        $this->assertSame(
            ['9', '20/03/2026', 'Predial', '900', 'ANA PEREZ', 'CALLE 1', 'PREDIAL 2026', '1,500.50', '31', 'Activo'],
            $sheet->rangeToArray('A7:J7', null, false, true)[0],
        );
        $this->assertSame(1500.5, $sheet->getCell('H7')->getValue());
        $this->assertSame(['Pago', 'Anulado'], [$sheet->getCell('J8')->getValue(), $sheet->getCell('J9')->getValue()]);
        $this->assertSame('64748B', $sheet->getStyle('A9')->getFont()->getColor()->getRGB());
    }

    public function test_the_total_leaves_out_the_annulled_and_reversed_receipts(): void
    {
        $sheet = $this->sheet();

        $this->assertSame('TOTAL 2 RECIBOS', $sheet->getCell('A10')->getValue());
        $this->assertSame(1600.5, (float) $sheet->getCell('H10')->getCalculatedValue());
        $this->assertSame('1 recibo anulado o reversado, fuera del total', $sheet->getCell('A11')->getValue());
    }

    public function test_without_receipts_the_total_is_zero(): void
    {
        $sheet = (new CashReceiptSpreadsheet(new Issuer('M', '1'), new CashReceiptSearch('1'), [], ''))->build()->getActiveSheet();

        $this->assertSame('TOTAL 0 RECIBOS', $sheet->getCell('A7')->getValue());
        $this->assertSame(0.0, $sheet->getCell('H7')->getValue());
        $this->assertNull($sheet->getCell('A8')->getValue());
    }

    private function sheet(): Worksheet
    {
        $row = fn (string $number, string $status, float $value): array => [
            'number' => $number, 'concept' => 'PREDIAL 2026', 'date' => '2026-03-20', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ',
            'address' => 'CALLE 1', 'value' => $value, 'settlement' => '31', 'type' => '1', 'type_label' => 'Predial', 'status' => $status,
        ];

        return (new CashReceiptSpreadsheet(
            new Issuer('MUNICIPIO', '800123-1'),
            new CashReceiptSearch('', '2026-03-01', '2026-03-31', '1'),
            [$row('9', 'S', 1500.5), $row('8', 'P', 100.0), $row('7', 'N', 40.0)],
            '11/12/2026 10:30',
        ))->build()->getActiveSheet();
    }
}
