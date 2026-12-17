<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\EstadoComprobantes;

use Modules\Contabilidad\ComprobantesSinUtilizar\ComprobantesSinUtilizar;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusReport;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class ComprobanteStatusSpreadsheetTest extends TestCase
{
    public function test_the_filters_name_the_period_and_the_voucher_type(): void
    {
        $types = [['code' => '5', 'name' => 'EGRESOS'], ['code' => '12', 'name' => 'NOTAS']];

        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Tipo: EGRESOS', ComprobanteStatusSpreadsheet::filterLabel('2026-01-01', '2026-03-31', '5', $types));
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Todos los tipos   ·   Con comprobantes en cero', ComprobanteStatusSpreadsheet::filterLabel('2026-01-01', '2026-03-31', '', $types, ['Con comprobantes en cero']));
        $this->assertSame('Tipo: 99', ComprobanteStatusSpreadsheet::filterLabel('', '', '99', $types));
        $this->assertSame('Del 01/01/2026 al 31/03/2026', ComprobanteStatusSpreadsheet::filterLabel('2026-01-01', '2026-03-31', null));
    }

    public function test_the_annulled_vouchers_sheet_has_the_screen_columns_and_totals(): void
    {
        $report = [
            'entries' => [
                self::line('0045', 1000.5, 0.0),
                self::line('0046', 0.0, 250.0),
            ],
            'debit' => 1000.5,
            'credit' => 250.0,
        ];

        $sheet = (new ComprobanteStatusSpreadsheet(new Issuer('Municipio', '800'), ComprobanteStatusReport::Annulled, 'Del 01/01/2026 al 31/03/2026', $report, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPROBANTES ANULADOS', $sheet->getCell('B3')->getValue());
        $this->assertSame(['Tipo comprobante', 'Comprobante', 'Fecha', 'Cuenta', 'Tercero', 'Concepto', 'Débito', 'Crédito'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        $this->assertSame(['EGRESOS', '45', '15/03/2026', '11100501', 'SUMINISTROS SAS', 'PAGO', '1,000.50', '0.00'], $sheet->rangeToArray('A7:H7', null, true, true)[0]);
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('D7')->getDataType());
        $this->assertSame('TOTAL 2 COMPROBANTES', $sheet->getCell('A9')->getValue());
        $this->assertSame(1000.5, $sheet->getCell('G9')->getValue());
        $this->assertSame(250.0, $sheet->getCell('H9')->getValue());
    }

    public function test_a_report_without_totals_counts_its_rows(): void
    {
        $report = ['entries' => [self::line('7', 0.0, 0.0)]];

        $sheet = (new ComprobanteStatusSpreadsheet(new Issuer('Municipio', '800'), ComprobanteStatusReport::UnknownAccounts, '', $report, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame(['Tipo comprobante', 'Comprobante', 'Fecha', 'Cuenta'], $sheet->rangeToArray('A6:D6', null, false, false)[0]);
        $this->assertNull($sheet->getCell('E6')->getValue());
        $this->assertSame('1 fila', $sheet->getCell('A8')->getValue());
    }

    public function test_the_unused_numbers_are_listed_one_per_row(): void
    {
        $report = ComprobanteStatusSpreadsheet::unusedNumbers([new ComprobantesSinUtilizar('EGRESOS', [3, 4]), new ComprobantesSinUtilizar('NOTAS', [1])]);

        $sheet = (new ComprobanteStatusSpreadsheet(new Issuer('Municipio', '800'), ComprobanteStatusReport::UnusedNumbers, 'Todos los tipos', $report, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame([['EGRESOS', 3], ['EGRESOS', 4], ['NOTAS', 1]], $sheet->rangeToArray('A7:B9', null, false, false));
        $this->assertSame('3 números', $sheet->getCell('A10')->getValue());
    }

    public function test_every_report_has_a_file_name_and_amount_totals_under_its_columns(): void
    {
        foreach (ComprobanteStatusReport::cases() as $kind) {
            $this->assertMatchesRegularExpression('/^[a-z_]+\.xlsx$/', $kind->fileName());
            $keys = array_column($kind->columns(), 'key');
            foreach (array_keys($kind->totals()) as $key) {
                $this->assertContains($key, $keys, $kind->name);
            }
        }
        $this->assertSame('comprobantes_sin_contabilizacion.xlsx', ComprobanteStatusReport::Unposted->fileName());
    }

    /**
     * @return array<string, string|float>
     */
    private static function line(string $number, float $debit, float $credit): array
    {
        return [
            'voucher_type_name' => 'EGRESOS',
            'voucher_number' => $number,
            'date' => '2026-03-15',
            'account' => '11100501',
            'third_party' => '900123',
            'third_party_name' => 'SUMINISTROS SAS',
            'concept' => 'PAGO',
            'debit' => $debit,
            'credit' => $credit,
        ];
    }
}
