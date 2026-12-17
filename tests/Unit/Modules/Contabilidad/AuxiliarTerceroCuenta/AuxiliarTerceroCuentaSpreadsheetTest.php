<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarTerceroCuenta;

use Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaCriteria;
use Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaEntry;
use Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaResult;
use Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class AuxiliarTerceroCuentaSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_the_opening_balance_each_line_and_the_totals(): void
    {
        $entry = new AuxiliarTerceroCuentaEntry('2026-03-10', '5', 'Recibo', '2', '0002', '01', '111005001', 'BANCO UNO', '01001', 'ANA PEREZ', 'Abono', 300.0, 250.0, 0.0, 550.0);
        $ledger = new AuxiliarTerceroCuentaResult('01001', 'ANA PEREZ', 300.0, [$entry], 250.0, 0.0, 550.0);
        $criteria = new AuxiliarTerceroCuentaCriteria('1105', '1110', '2026-03-01', '2026-03-31', '01001');

        $sheet = (new AuxiliarTerceroCuentaSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $criteria, $ledger, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('AUXILIAR POR TERCERO Y CUENTA', $sheet->getCell('B3')->getValue());
        $this->assertSame(
            'Tercero 01001 - ANA PEREZ   ·   Cuentas 1105 a 1110   ·   Del 01/03/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00',
            $sheet->getCell('B4')->getValue(),
        );
        $this->assertSame(
            ['Fecha', 'Tipo comprobante', 'No. comprobante', 'CC', 'Cuenta', 'Nombre cuenta', 'Detalle', 'Tercero', 'Nombre tercero', 'Saldo anterior', 'Débito', 'Crédito', 'Nuevo saldo'],
            $sheet->rangeToArray('A6:M6', null, false, false)[0],
        );
        $this->assertSame(['Saldo inicial', 300.0], [$sheet->getCell('G7')->getValue(), $sheet->getCell('M7')->getValue()]);
        $this->assertSame(
            ['10/03/2026', 'Recibo', '0002', '01', '111005001', 'BANCO UNO', 'Abono', '01001', 'ANA PEREZ', '300.00', '250.00', '0.00', '550.00'],
            $sheet->rangeToArray('A8:M8', null, true, true)[0],
        );
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('H8')->getDataType());
        $this->assertSame('TOTALES (1 MOVIMIENTO)', $sheet->getCell('A9')->getValue());
        $this->assertSame([300.0, 250.0, 0.0, 550.0], $sheet->rangeToArray('J9:M9', null, false, false)[0]);
        $this->assertSame('Auxiliar tercero cuenta', $sheet->getTitle());
    }

    public function test_the_filters_cover_every_third_party_and_a_single_account(): void
    {
        $criteria = new AuxiliarTerceroCuentaCriteria('1105', '1105', '2026-03-01', '2026-03-31', costCenter: '01');

        $this->assertSame(
            'Todos los terceros   ·   Cuenta 1105   ·   Del 01/03/2026 al 31/03/2026   ·   Centro de costo 01',
            AuxiliarTerceroCuentaSpreadsheet::filterLabel($criteria, new AuxiliarTerceroCuentaResult('', '', 0.0, [], 0.0, 0.0, 0.0)),
        );
    }
}
