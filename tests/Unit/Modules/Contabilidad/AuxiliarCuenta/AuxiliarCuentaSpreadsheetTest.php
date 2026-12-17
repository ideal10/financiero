<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuenta;

use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaCriteria;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaEntry;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaResult;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class AuxiliarCuentaSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_entry_under_matching_headings_and_the_totals(): void
    {
        $sheet = $this->spreadsheet()->build()->getActiveSheet();

        $this->assertSame('AUXILIAR POR CUENTA', $sheet->getCell('B3')->getValue());
        $this->assertSame(
            'Cuenta 111005001 - BANCO UNO   ·   Del 01/03/2026 al 31/03/2026   ·   CC 01   ·   Resumido, Sin reversión   ·   Generado el 12/12/2026 09:00',
            $sheet->getCell('B4')->getValue(),
        );
        $this->assertSame(
            ['Fecha', 'Tipo comprobante', 'No. comprobante', 'CC', 'Tercero', 'Nombre tercero', 'Detalle', 'Saldo anterior', 'Débito', 'Crédito', 'Nuevo saldo'],
            $sheet->rangeToArray('A6:K6', null, false, false)[0],
        );
        $this->assertSame(
            ['10/03/2026', 'Recibo', '0002', '01', '1001', 'ANA PEREZ', 'Pago', '1,300.00', '250.00', '0.00', '1,550.00'],
            $sheet->rangeToArray('A7:K7', null, true, true)[0],
        );
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C7')->getDataType());
        $this->assertSame('TOTALES', $sheet->getCell('A8')->getValue());
        $this->assertSame([1300.0, 250.0, 0.0, 1550.0], $sheet->rangeToArray('H8:K8', null, false, false)[0]);
        $this->assertSame('Auxiliar', $sheet->getTitle());
    }

    public function test_the_detailed_excel_carries_the_account_and_the_debit_and_credit_totals(): void
    {
        $sheet = $this->spreadsheet()->buildDetailed()->getActiveSheet();

        $this->assertSame(
            ['Fecha', 'Tipo comprobante', 'No. comprobante', 'CC', 'Cuenta', 'Nombre cuenta', 'Tercero', 'Nombre tercero', 'Detalle', 'Saldo anterior', 'Débitos', 'Créditos', 'Saldo final'],
            $sheet->rangeToArray('A6:M6', null, false, false)[0],
        );
        $this->assertSame(
            ['10/03/2026', 'Recibo', '0002', '01', '111005001', 'BANCO UNO', '1001', 'ANA PEREZ', 'Pago', '1,300.00', '250.00', '0.00', '1,550.00'],
            $sheet->rangeToArray('A7:M7', null, true, true)[0],
        );
        $this->assertSame('TOTALES', $sheet->getCell('A8')->getValue());
        $this->assertSame([null, 250.0, 0.0, null], $sheet->rangeToArray('J8:M8', null, false, false)[0]);
        $this->assertSame('Auxiliar detallado', $sheet->getTitle());
    }

    public function test_an_empty_ledger_keeps_its_headings_and_totals(): void
    {
        $ledger = new AuxiliarCuentaResult('111005001', 'BANCO UNO', 0.0, [], 0.0, 0.0, 0.0);
        $criteria = new AuxiliarCuentaCriteria('111005001', '2026-03-01', '2026-03-31', summarized: false, withoutReversals: false);

        $sheet = (new AuxiliarCuentaSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $criteria, $ledger, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('Cuenta 111005001 - BANCO UNO   ·   Del 01/03/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTALES', $sheet->getCell('A7')->getValue());
    }

    private function spreadsheet(): AuxiliarCuentaSpreadsheet
    {
        $entry = new AuxiliarCuentaEntry('2026-03-10', 5, 'Recibo', '0002', '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Pago', 1300.0, 250.0, 0.0, 1550.0);
        $ledger = new AuxiliarCuentaResult('111005001', 'BANCO UNO', 1300.0, [$entry], 250.0, 0.0, 1550.0);
        $criteria = new AuxiliarCuentaCriteria('111005001', '2026-03-01', '2026-03-31', '01');

        return new AuxiliarCuentaSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $criteria, $ledger, '12/12/2026 09:00');
    }
}
