<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ComprobanteSpreadsheetTest extends TestCase
{
    public function test_it_writes_the_heading_the_lines_apart_from_their_names_and_the_totals(): void
    {
        $sheet = (new ComprobanteSpreadsheet(new Issuer('Municipio', '900'), VoucherExportFixture::export(annulled: true), '11/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('Municipio', $sheet->getCell('B1')->getValue());
        $this->assertSame('COMPROBANTE CONTABLE', $sheet->getCell('B3')->getValue());
        $this->assertSame('16 - NOTA CONTABLE   ·   Número 9   ·   Fecha 10/03/2024   ·   Anulado', $sheet->getCell('B4')->getValue());
        $this->assertSame('Pago de servicios', $sheet->getCell('B5')->getValue());
        $this->assertSame('Cuenta', $sheet->getCell('A8')->getValue());

        $this->assertSame(
            ['110505001', 'CAJA PRINCIPAL', '1001', 'ANA PEREZ', '01 - CENTRAL', 'Pago de servicios públicos del mes', 1500.75, 0.0],
            $sheet->rangeToArray('A9:H9', null, false, false)[0],
        );
        $this->assertSame(['240501001', '', '9999', '', '99', 'Cuenta por pagar', 0.0, 1500.75], $sheet->rangeToArray('A10:H10', null, false, false)[0]);
        $this->assertSame(['TOTALES', 1500.75, 1500.75], [$sheet->getCell('A11')->getValue(), $sheet->getCell('G11')->getValue(), $sheet->getCell('H11')->getValue()]);
        $this->assertSame('2 líneas', $sheet->getCell('A12')->getValue());
    }
}
