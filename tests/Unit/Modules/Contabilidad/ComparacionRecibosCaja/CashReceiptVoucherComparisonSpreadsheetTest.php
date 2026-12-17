<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionRecibosCaja;

use Modules\Contabilidad\ComparacionRecibosCaja\CashReceiptVoucherComparisonEntry;
use Modules\Contabilidad\ComparacionRecibosCaja\CashReceiptVoucherComparisonSpreadsheet;
use Modules\Contabilidad\ComparacionRecibosCaja\CashReceiptVoucherComparisonStatus;
use Modules\Contabilidad\ComparacionRecibosCaja\CashReceiptVoucherSource;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class CashReceiptVoucherComparisonSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_receipt_with_its_statuses_and_the_totals(): void
    {
        $entries = [
            $this->entry('0045', 1500.0, 1500.0, 0.0, CashReceiptVoucherComparisonStatus::Matching),
            $this->entry('0046', 800.0, 500.0, 300.0, CashReceiptVoucherComparisonStatus::Difference),
            $this->entry('0047', 100.0, 0.0, 100.0, CashReceiptVoucherComparisonStatus::Annulled, treasuryStatus: 'N', isVoucherActive: false),
        ];

        $sheet = (new CashReceiptVoucherComparisonSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), CashReceiptVoucherSource::CashReceipt, '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR RECIBO DE INGRESO (RECIBO DE CAJA) - CONTABILIDAD', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Id recaudo', 'Concepto', 'Tesorería: estado', 'Contabilidad: estado', 'Tesorería: valor total', 'Contabilidad: valor total', 'Diferencia', 'Estado'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertSame('0045', $sheet->getCell('A7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A7')->getDataType());
        $this->assertSame(['S', 'S', 1500.0, 1500.0, 0.0], [$sheet->getCell('C7')->getValue(), $sheet->getCell('D7')->getValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('F7')->getValue(), $sheet->getCell('G7')->getValue()]);
        $this->assertNull($sheet->getCell('H7')->getValue());
        $this->assertSame([300.0, 'Diferencias'], [$sheet->getCell('G8')->getValue(), $sheet->getCell('H8')->getValue()]);
        $this->assertSame(['N', 'N', 'Anulado'], [$sheet->getCell('C9')->getValue(), $sheet->getCell('D9')->getValue(), $sheet->getCell('H9')->getValue()]);
        $this->assertSame('TOTAL', $sheet->getCell('A10')->getValue());
        $this->assertSame([2400.0, 2000.0, 400.0], [$sheet->getCell('E10')->getValue(), $sheet->getCell('F10')->getValue(), $sheet->getCell('G10')->getValue()]);
    }

    public function test_every_source_has_its_own_title_and_file_name(): void
    {
        $this->assertSame(
            ['comparar_recibos_caja.xlsx', 'comparar_recaudo_servicios_publicos.xlsx'],
            array_map(CashReceiptVoucherComparisonSpreadsheet::fileName(...), CashReceiptVoucherSource::cases()),
        );

        $sheet = (new CashReceiptVoucherComparisonSpreadsheet(new Issuer('', ''), CashReceiptVoucherSource::PublicServiceReceipt, '2026-01-01', '2026-01-31', [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR RECAUDO SERVICIOS PÚBLICOS - CONTABILIDAD', $sheet->getCell('B3')->getValue());
    }

    public function test_an_empty_report_keeps_its_heading_and_total(): void
    {
        $sheet = (new CashReceiptVoucherComparisonSpreadsheet(new Issuer('', ''), CashReceiptVoucherSource::CashReceipt, '2026-01-01', '2026-01-31', [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('Del 01/01/2026 al 31/01/2026', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }

    private function entry(string $id, float $treasury, float $voucher, float $difference, CashReceiptVoucherComparisonStatus $status, string $treasuryStatus = 'S', bool $isVoucherActive = true): CashReceiptVoucherComparisonEntry
    {
        return new CashReceiptVoucherComparisonEntry($id, 'Recibo de marzo', $treasuryStatus, $isVoucherActive, $treasury, $voucher, $difference, $status, false, '5', '1');
    }
}
