<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuentas;

use Modules\Contabilidad\AuxiliarCuenta\AccountLedgerEntry;
use Modules\Contabilidad\AuxiliarCuentas\AccountRangeLedgerAccount;
use Modules\Contabilidad\AuxiliarCuentas\AccountRangeLedgerCriteria;
use Modules\Contabilidad\AuxiliarCuentas\AccountRangeLedgerResult;
use Modules\Contabilidad\AuxiliarCuentas\AccountRangeLedgerSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class AccountRangeLedgerSpreadsheetTest extends TestCase
{
    public function test_the_excel_bands_each_account_over_its_entries_with_its_subtotal(): void
    {
        $result = new AccountRangeLedgerResult([
            new AccountRangeLedgerAccount('111005001', 'BANCO UNO', [
                new AccountLedgerEntry('2026-03-10', 5, 'Recibo', '0002', '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Pago', 1300.0, 250.0, 0.0, 1550.0),
                new AccountLedgerEntry('2026-03-11', 6, 'Egreso', '0003', '111005001', 'BANCO UNO', '01', '1002', 'LUIS GOMEZ', 'Giro', 1550.0, 0.0, 50.0, 1500.0),
            ]),
            new AccountRangeLedgerAccount('111005002', 'BANCO DOS', [
                new AccountLedgerEntry('2026-03-12', 5, 'Recibo', '0004', '111005002', 'BANCO DOS', '02', '1001', 'ANA PEREZ', 'Pago', 0.0, 10.0, 0.0, 10.0),
            ]),
        ], 260.0, 50.0);
        $criteria = new AccountRangeLedgerCriteria('111005001', '111005002', '2026-03-01', '2026-03-31', summarized: true);

        $sheet = (new AccountRangeLedgerSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $criteria, $result, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('AUXILIAR DE VARIAS CUENTAS', $sheet->getCell('B3')->getValue());
        $this->assertSame(
            'Cuentas de 111005001 a 111005002   ·   Del 01/03/2026 al 31/03/2026   ·   Resumido   ·   Generado el 12/12/2026 09:00',
            $sheet->getCell('B4')->getValue(),
        );
        $this->assertSame(
            ['Fecha', 'Tipo comprobante', 'No. comprobante', 'CC', 'Cuenta', 'Nombre cuenta', 'Tercero', 'Nombre tercero', 'Detalle', 'Saldo anterior', 'Débitos', 'Créditos', 'Saldo final'],
            $sheet->rangeToArray('A6:M6', null, false, false)[0],
        );
        $this->assertSame('111005001 - BANCO UNO', $sheet->getCell('A7')->getValue());
        $this->assertSame(
            ['10/03/2026', 'Recibo', '0002', '01', '111005001', 'BANCO UNO', '1001', 'ANA PEREZ', 'Pago', '1,300.00', '250.00', '0.00', '1,550.00'],
            $sheet->rangeToArray('A8:M8', null, true, true)[0],
        );
        $this->assertSame(['Total cuenta', null, 250.0, 50.0, 1500.0], $sheet->rangeToArray('I10:M10', null, false, false)[0]);
        $this->assertSame('111005002 - BANCO DOS', $sheet->getCell('A11')->getValue());
        $this->assertSame([10.0, 0.0, 10.0], $sheet->rangeToArray('K13:M13', null, false, false)[0]);
        $this->assertSame('TOTAL 2 CUENTAS', $sheet->getCell('A14')->getValue());
        $this->assertSame([260.0, 50.0], $sheet->rangeToArray('K14:L14', null, false, false)[0]);
    }

    public function test_an_empty_report_keeps_its_headings_and_totals(): void
    {
        $criteria = new AccountRangeLedgerCriteria('', '1110', '2026-03-01', '2026-03-31', '01');

        $sheet = (new AccountRangeLedgerSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $criteria, new AccountRangeLedgerResult([], 0.0, 0.0), '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('Cuentas hasta 1110   ·   Del 01/03/2026 al 31/03/2026   ·   CC 01', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL 0 CUENTAS', $sheet->getCell('A7')->getValue());
    }
}
