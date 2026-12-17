<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionDocumentoOrigen;

use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenCriteria;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenEntry;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenSpreadsheet;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenStatus;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenSource;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ComparacionDocumentoOrigenSpreadsheetTest extends TestCase
{
    public function test_the_excel_of_a_settlement_page_lists_each_movement_with_its_crossing_and_the_totals(): void
    {
        $entries = [
            $this->entry(debit: 0, credit: 1000, crossed: ['70 - 71', 900.0, 100.0]),
            $this->entry(debit: 600, credit: 0, crossed: null),
        ];

        $sheet = $this->spreadsheet(ComparacionDocumentoOrigenSource::IncomeSettlement, $entries, '1')->getActiveSheet();

        $this->assertSame('COMPARAR INGRESOS LIQUIDACIÓN - RECAUDO TRANSFERENCIA O INGRESOS INTERNOS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Cuenta: 111005001 BANCOS   ·   Agrupado: NO   ·   Tipo: 1 - Recaudo Transferencia   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Fecha', 'Tipo comp', 'No comp', 'CC', 'Tercero', 'Detalle', 'Débito', 'Crédito', 'Recaudo', 'Valor', 'Diferencia'], $sheet->rangeToArray('A6:K6', null, false, false)[0]);
        $this->assertSame(['05/03/2026', '0 28 - TIPO', '5', '01', 'ACME', 'Pago', 0.0, 1000.0, '70 - 71', 900.0, 100.0], [
            $sheet->getCell('A7')->getFormattedValue(), $sheet->getCell('B7')->getValue(), $sheet->getCell('C7')->getValue(), $sheet->getCell('D7')->getValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('F7')->getValue(),
            $sheet->getCell('G7')->getValue(), $sheet->getCell('H7')->getValue(), $sheet->getCell('I7')->getValue(), $sheet->getCell('J7')->getValue(), $sheet->getCell('K7')->getValue(),
        ]);
        $this->assertSame(['-', '-', '-'], [$sheet->getCell('I8')->getValue(), $sheet->getCell('J8')->getValue(), $sheet->getCell('K8')->getValue()]);
        $this->assertSame('TOTAL', $sheet->getCell('A9')->getValue());
        $this->assertSame([600.0, 1000.0, 900.0, 100.0], [$sheet->getCell('G9')->getValue(), $sheet->getCell('H9')->getValue(), $sheet->getCell('J9')->getValue(), $sheet->getCell('K9')->getValue()]);
    }

    public function test_the_excel_of_a_payroll_page_has_the_balances_and_the_status(): void
    {
        $entries = [
            $this->entry(debit: 0, credit: 1000, crossed: ['60', 300.0, 700.0], balances: [0.0, -1000.0]),
            $this->entry(debit: 50, credit: 0, crossed: null, balances: [-1000.0, -950.0], status: ComparacionDocumentoOrigenStatus::OtherType),
        ];

        $sheet = $this->spreadsheet(ComparacionDocumentoOrigenSource::PayrollDisbursement, $entries, '')->getActiveSheet();

        $this->assertSame(
            ['Fecha', 'Tipo comp', 'No comp', 'CC', 'Tercero', 'Detalle', 'Saldo anterior', 'Débito', 'Crédito', 'Saldo final', 'Egreso', 'Valor', 'Diferencia', 'Estado'],
            $sheet->rangeToArray('A6:N6', null, false, false)[0],
        );
        $this->assertSame([0.0, 0.0, 1000.0, -1000.0, '60', 300.0, 700.0], [
            $sheet->getCell('G7')->getValue(), $sheet->getCell('H7')->getValue(), $sheet->getCell('I7')->getValue(), $sheet->getCell('J7')->getValue(), $sheet->getCell('K7')->getValue(), $sheet->getCell('L7')->getValue(), $sheet->getCell('M7')->getValue(),
        ]);
        $this->assertSame([null, 'Otro tipo'], [$sheet->getCell('N7')->getValue(), $sheet->getCell('N8')->getValue()]);
        $this->assertSame([50.0, 1000.0, 300.0, 700.0], [$sheet->getCell('H9')->getValue(), $sheet->getCell('I9')->getValue(), $sheet->getCell('L9')->getValue(), $sheet->getCell('M9')->getValue()]);
        $this->assertStringContainsString('Agrupado: SI', (string) $sheet->getCell('B4')->getValue());
        $this->assertStringNotContainsString('Tipo:', (string) $sheet->getCell('B4')->getValue());
    }

    public function test_an_empty_report_keeps_its_heading_and_total(): void
    {
        $sheet = $this->spreadsheet(ComparacionDocumentoOrigenSource::PayableDisbursement, [], '1')->getActiveSheet();

        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }

    /**
     * @param  list<ComparacionDocumentoOrigenEntry>  $entries
     */
    private function spreadsheet(ComparacionDocumentoOrigenSource $source, array $entries, string $group): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $criteria = new ComparacionDocumentoOrigenCriteria('2026-01-01', '2026-03-31', '111005001', $source->isPayroll(), $group);

        return (new ComparacionDocumentoOrigenSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $source, $criteria, 'BANCOS', $entries, '12/12/2026 09:00'))->build();
    }

    /**
     * @param  array{0: string, 1: float, 2: float}|null  $crossed
     * @param  array{0: float, 1: float}|null  $balances
     */
    private function entry(float $debit, float $credit, ?array $crossed, ?array $balances = null, ComparacionDocumentoOrigenStatus $status = ComparacionDocumentoOrigenStatus::Matching): ComparacionDocumentoOrigenEntry
    {
        return new ComparacionDocumentoOrigenEntry(0, '2026-03-05', '28', '0 28 - TIPO', '5', '01', 'ACME', 'Pago', $debit, $credit, $balances[0] ?? null, $balances[1] ?? null, $crossed !== null, $crossed[0] ?? '', $crossed[1] ?? null, $crossed[2] ?? null, $status, '1');
    }
}
