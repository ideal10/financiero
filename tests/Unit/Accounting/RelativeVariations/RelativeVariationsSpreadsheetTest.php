<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\RelativeVariations;

use App\Accounting\RelativeVariations\RelativeVariationsCriteria;
use App\Accounting\RelativeVariations\RelativeVariationsLine;
use App\Accounting\RelativeVariations\RelativeVariationsResult;
use App\Accounting\RelativeVariations\RelativeVariationsSpreadsheet;
use App\Accounting\RelativeVariations\ReportingPeriod;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class RelativeVariationsSpreadsheetTest extends TestCase
{
    public function test_the_sheet_has_the_screens_rows_formulas_and_totals(): void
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
        $this->assertSame('Vigencia 2026 frente a 2025   ·   Periodo Abr-Jun (2026-04-01 a 2026-06-30)', $sheet->getCell('B4')->getValue());
        $this->assertSame(['111005001', 'Banco', 100.0, 150.0, 50.0, 50.0], $sheet->rangeToArray('A9:F9', null, false, false)[0]);
        $this->assertSame(['111005002', 'Banco dos', 0.0, 5.56, 5.56, null], $sheet->rangeToArray('A10:F10', null, false, false)[0]);
        $this->assertTrue($sheet->getStyle('A8')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('A9')->getFont()->getBold());
        $this->assertSame('D0FAE5', $sheet->getStyle('A11')->getFill()->getStartColor()->getRGB());
        $this->assertSame(['TOTALES', null, 107.0, 162.56], $sheet->rangeToArray('A12:D12', null, false, false)[0]);
    }
}
