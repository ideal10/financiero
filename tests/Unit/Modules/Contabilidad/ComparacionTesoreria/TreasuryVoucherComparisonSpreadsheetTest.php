<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionTesoreria;

use Modules\Contabilidad\ComparacionTesoreria\TreasuryVoucherComparisonEntry;
use Modules\Contabilidad\ComparacionTesoreria\TreasuryVoucherComparisonSpreadsheet;
use Modules\Contabilidad\ComparacionTesoreria\TreasuryVoucherComparisonStatus;
use Modules\Contabilidad\ComparacionTesoreria\TreasuryVoucherSource;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class TreasuryVoucherComparisonSpreadsheetTest extends TestCase
{
    public function test_the_excel_of_the_bank_transfers_lists_each_one_with_its_status_and_the_totals(): void
    {
        $entries = [
            $this->entry('0045', 1500.0, 1500.0, TreasuryVoucherComparisonStatus::Matching, direction: 'SALIDA', transferType: 'SDF'),
            $this->entry('0046', 800.0, 500.0, TreasuryVoucherComparisonStatus::Difference, direction: 'ENTRADA', transferType: 'INT', treasuryStatus: 'S'),
        ];

        $sheet = (new TreasuryVoucherComparisonSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), TreasuryVoucherSource::BankTransfer, '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR TRASLADOS BANCARIOS - CONTABILIDAD', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Tesorería: estado', 'Código', 'Fecha', 'Movimiento', 'Tipo', 'Descripción', 'Tesorería: valor', 'Contabilidad: estado', 'Contabilidad: débito', 'Contabilidad: crédito', 'Diferencia', 'Estado'],
            $sheet->rangeToArray('A6:L6', null, false, false)[0],
        );
        $this->assertSame('0045', $sheet->getCell('B7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B7')->getDataType());
        $this->assertSame('05/03/2026', $sheet->getCell('C7')->getFormattedValue());
        $this->assertSame(['SALIDA', 'SDF', 1500.0], [$sheet->getCell('D7')->getValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('G7')->getValue()]);
        $this->assertNull($sheet->getCell('L7')->getValue());
        $this->assertSame([300.0, 'Diferencias'], [$sheet->getCell('K8')->getValue(), $sheet->getCell('L8')->getValue()]);
        $this->assertSame('TOTAL', $sheet->getCell('A9')->getValue());
        $this->assertSame([2300.0, 0.0, 2000.0, 300.0], [$sheet->getCell('G9')->getValue(), $sheet->getCell('I9')->getValue(), $sheet->getCell('J9')->getValue(), $sheet->getCell('K9')->getValue()]);
    }

    public function test_the_excel_of_the_payments_shows_the_account_and_the_cost_center(): void
    {
        $entries = [$this->entry('0050', 100.0, 100.0, TreasuryVoucherComparisonStatus::Annulled, costCenter: '01', treasuryStatus: 'N')];

        $sheet = (new TreasuryVoucherComparisonSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), TreasuryVoucherSource::ThirdPartyPayment, '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR PAGOS RECAUDOS TERCEROS - CONTABILIDAD', $sheet->getCell('B3')->getValue());
        $this->assertSame(['Cuenta', 'CC'], [$sheet->getCell('D6')->getValue(), $sheet->getCell('E6')->getValue()]);
        $this->assertSame(['111005001', '01', 'Anulado'], [$sheet->getCell('D7')->getValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('L7')->getValue()]);
    }

    public function test_every_source_has_its_own_file_name(): void
    {
        $this->assertSame(
            ['comparar_traslados_bancarios.xlsx', 'comparar_recaudo_terceros.xlsx', 'comparar_otros_egresos.xlsx'],
            array_map(TreasuryVoucherComparisonSpreadsheet::fileName(...), TreasuryVoucherSource::cases()),
        );
    }

    public function test_an_empty_report_keeps_its_heading_and_total(): void
    {
        $sheet = (new TreasuryVoucherComparisonSpreadsheet(new Issuer('', ''), TreasuryVoucherSource::OtherDisbursement, '2026-01-01', '2026-01-31', [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('Del 01/01/2026 al 31/01/2026', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }

    private function entry(string $id, float $treasury, float $credit, TreasuryVoucherComparisonStatus $status, ?string $costCenter = null, ?string $transferType = null, ?string $direction = null, string $treasuryStatus = 'S'): TreasuryVoucherComparisonEntry
    {
        return new TreasuryVoucherComparisonEntry($id, '2026-03-05', $treasuryStatus, '111005001', $costCenter, $transferType, $direction, 'Traslado marzo', $treasury, $treasuryStatus === 'S', 0.0, $credit, $treasury - $credit, $status, '10');
    }
}
