<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarTercero;

use Modules\Contabilidad\AuxiliarTercero\ThirdPartyMovementsCriteria;
use Modules\Contabilidad\AuxiliarTercero\ThirdPartyMovementsEntry;
use Modules\Contabilidad\AuxiliarTercero\ThirdPartyMovementsResult;
use Modules\Contabilidad\AuxiliarTercero\ThirdPartyMovementsSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class ThirdPartyMovementsSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_the_opening_balance_each_line_and_the_totals(): void
    {
        $entry = new ThirdPartyMovementsEntry('2026-03-10', '5', 'Recibo', '2', '0002', '01', '111005001', 'BANCO UNO', '1001', 'ANA PEREZ', 'Abono', 300.0, 250.0, 0.0, 550.0);
        $movements = new ThirdPartyMovementsResult('1001', 'ANA PEREZ', 300.0, [$entry], 250.0, 0.0, 550.0);
        $criteria = new ThirdPartyMovementsCriteria('1001', '2026-03-01', '2026-03-31', '2026', '01');

        $sheet = (new ThirdPartyMovementsSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $criteria, $movements, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('AUXILIAR POR TERCERO', $sheet->getCell('B3')->getValue());
        $this->assertSame(
            'Tercero 1001 - ANA PEREZ   ·   Del 01/03/2026 al 31/03/2026   ·   Centro de costo 01   ·   Generado el 12/12/2026 09:00',
            $sheet->getCell('B4')->getValue(),
        );
        $this->assertSame(
            ['Fecha', 'Tipo comprobante', 'No. comprobante', 'CC', 'Cuenta', 'Nombre cuenta', 'Detalle', 'Saldo anterior', 'Débitos', 'Créditos', 'Saldo final'],
            $sheet->rangeToArray('A6:K6', null, false, false)[0],
        );
        $this->assertSame(['Saldo inicial', 300.0], [$sheet->getCell('G7')->getValue(), $sheet->getCell('K7')->getValue()]);
        $this->assertSame(
            ['10/03/2026', 'Recibo', '0002', '01', '111005001', 'BANCO UNO', 'Abono', '300.00', '250.00', '0.00', '550.00'],
            $sheet->rangeToArray('A8:K8', null, true, true)[0],
        );
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C8')->getDataType());
        $this->assertSame('TOTALES (1 MOVIMIENTO)', $sheet->getCell('A9')->getValue());
        $this->assertSame([300.0, 250.0, 0.0, 550.0], $sheet->rangeToArray('H9:K9', null, false, false)[0]);
        $this->assertSame('Auxiliar tercero', $sheet->getTitle());
    }

    public function test_an_empty_report_keeps_the_opening_balance_and_the_totals(): void
    {
        $movements = new ThirdPartyMovementsResult('1001', '', 0.0, [], 0.0, 0.0, 0.0);
        $criteria = new ThirdPartyMovementsCriteria('1001', '2026-03-01', '2026-03-31', '2026');

        $sheet = (new ThirdPartyMovementsSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $criteria, $movements, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('Tercero 1001   ·   Del 01/03/2026', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTALES (0 MOVIMIENTOS)', $sheet->getCell('A8')->getValue());
    }
}
