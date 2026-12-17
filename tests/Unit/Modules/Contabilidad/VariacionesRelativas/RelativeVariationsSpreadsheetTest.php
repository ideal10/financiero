<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\VariacionesRelativas;

use Modules\Contabilidad\VariacionesRelativas\RelativeVariationsCriteria;
use Modules\Contabilidad\VariacionesRelativas\RelativeVariationsLine;
use Modules\Contabilidad\VariacionesRelativas\RelativeVariationsResult;
use Modules\Contabilidad\VariacionesRelativas\RelativeVariationsSpreadsheet;
use Modules\Contabilidad\VariacionesRelativas\ReportingPeriod;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class RelativeVariationsSpreadsheetTest extends TestCase
{
    public function test_the_sheet_has_the_screen_rows_with_the_mayor_accounts_in_bold_and_the_totals(): void
    {
        $result = new RelativeVariationsResult([
            new RelativeVariationsLine('1110', 'Depositos', 100.0, 150.0, false),
            new RelativeVariationsLine('111005001', 'Banco', 100.0, 150.0, true),
            new RelativeVariationsLine('111005002', 'Banco dos', 0.0, 5.555, true),
            new RelativeVariationsLine('111005003', 'Igual', 7.0, 7.0, true),
        ]);
        $criteria = new RelativeVariationsCriteria(2026, new ReportingPeriod(2, '10406', 'Abr-Jun'));

        $sheet = (new RelativeVariationsSpreadsheet(new Issuer('Municipio', '800'), $criteria, $result, '11/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('VARIACIONES RELATIVAS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Vigencia 2026 frente a 2025   ·   Periodo Abr-Jun (01/04/2026 a 30/06/2026)   ·   Generado el 11/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Código', 'Cuenta', 'Saldo final vigencia anterior', 'Saldo final vigencia actual', 'Variación relativa', 'Variación porcentual'],
            $sheet->rangeToArray('A6:F6', null, false, false)[0],
        );
        $this->assertSame(['111005001', 'Banco', 100.0, 150.0, 50.0, 0.5], $sheet->rangeToArray('A8:F8', null, false, false)[0]);
        $this->assertSame(['111005002', 'Banco dos', 0.0, 5.56, 5.56, null], $sheet->rangeToArray('A9:F9', null, false, false)[0]);
        $this->assertSame('50.00 %', $sheet->getCell('F8')->getFormattedValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A8')->getDataType());
        $this->assertTrue($sheet->getStyle('A7')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('A8')->getFont()->getBold());
        $this->assertSame(0.0, $sheet->getCell('F10')->getValue());
        $this->assertSame('TOTALES', $sheet->getCell('A11')->getValue());
        $this->assertSame([107.0, 162.56], [$sheet->getCell('C11')->getValue(), $sheet->getCell('D11')->getValue()]);
    }
}
