<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuentaTercero;

use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroCriteria;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroLine;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroResult;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class AuxiliarCuentaTerceroSpreadsheetTest extends TestCase
{
    public function test_the_excel_bands_each_account_over_its_third_parties_with_cents_and_totals(): void
    {
        $report = new AuxiliarCuentaTerceroResult([
            new AuxiliarCuentaTerceroLine('111005001', 'BANCO UNO', '01001', 'ANA PEREZ', 1300.0, 250.004, 0.0, 1550.004),
            new AuxiliarCuentaTerceroLine('111005001', 'BANCO UNO', '1002', 'LUIS GOMEZ', 0.0, 10.0, 5.0, 5.0),
            new AuxiliarCuentaTerceroLine('111005002', 'BANCO DOS', '1001', 'ANA PEREZ', 20.0, 0.0, 0.0, 20.0),
        ], 1320.0, 260.004, 5.0, 1575.004);
        $criteria = new AuxiliarCuentaTerceroCriteria('111005001', '111005002', '2026-03-01', '2026-03-31', consolidated: true);

        $sheet = (new AuxiliarCuentaTerceroSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $criteria, $report, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('AUXILIAR POR CUENTA Y TERCERO', $sheet->getCell('B3')->getValue());
        $this->assertSame(
            'Cuentas 111005001 a 111005002   ·   Del 01/03/2026 al 31/03/2026   ·   Con consolidación   ·   Generado el 12/12/2026 09:00',
            $sheet->getCell('B4')->getValue(),
        );
        $this->assertSame(['Cuenta', 'Tercero', 'Nombre tercero', 'Saldo inicial', 'Débitos', 'Créditos', 'Saldo'], $sheet->rangeToArray('A6:G6', null, false, false)[0]);
        $this->assertSame('111005001 - BANCO UNO', $sheet->getCell('A7')->getValue());
        $this->assertSame(['111005001', '01001', 'ANA PEREZ', 1300.0, 250.0, 0.0, 1550.0], $sheet->rangeToArray('A8:G8', null, false, false)[0]);
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B8')->getDataType());
        $this->assertSame(['Total cuenta 111005001', 1300.0, 260.0, 5.0, 1555.0], $sheet->rangeToArray('C10:G10', null, false, false)[0]);
        $this->assertSame('111005002 - BANCO DOS', $sheet->getCell('A11')->getValue());
        $this->assertSame('TOTALES', $sheet->getCell('A14')->getValue());
        $this->assertSame([1320.0, 260.0, 5.0, 1575.0], $sheet->rangeToArray('D14:G14', null, false, false)[0]);
    }

    public function test_the_filters_name_every_account_and_the_third_party(): void
    {
        $criteria = new AuxiliarCuentaTerceroCriteria('', '', '2026-03-01', '2026-03-31', '1001', '01');

        $this->assertSame(
            'Todas las cuentas   ·   Del 01/03/2026 al 31/03/2026   ·   Tercero 1001   ·   Centro de costo 01',
            AuxiliarCuentaTerceroSpreadsheet::filterLabel($criteria),
        );
    }
}
