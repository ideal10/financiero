<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use App\Pdf\Issuer;
use Modules\Tesoreria\Egreso\DisbursementList;
use Modules\Tesoreria\Egreso\DisbursementListSpreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class DisbursementListSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_disbursement_under_its_heading_with_the_total(): void
    {
        $list = DisbursementList::fromScreen([
            ['id_egreso' => '0045', 'id_orden' => '0120', 'nombre' => 'NURY ROMERO', 'fecha' => '11/11/2026', 'valortotal' => '1500.5', 'concepto' => 'Tercer pago CPS 165', 'pago' => 'transferencia', 'estado' => 'S'],
            ['id_egreso' => '0046', 'id_orden' => '0121', 'nombre' => 'ANA PEREZ', 'fecha' => '12/11/2026', 'valortotal' => 200, 'concepto' => 'Anticipo', 'pago' => 'cheque', 'estado' => 'N'],
        ]);

        $sheet = (new DisbursementListSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $list, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('GIRO DE CHEQUES', $sheet->getCell('B3')->getValue());
        $this->assertSame('2 egresos   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Egreso', 'Orden de pago', 'Nombre', 'Fecha', 'Valor', 'Concepto', 'Medio de pago', 'Estado'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertSame('0045', $sheet->getCell('A7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B7')->getDataType());
        $this->assertSame('11/11/2026', $sheet->getCell('D7')->getFormattedValue());
        $this->assertSame(1500.5, $sheet->getCell('E7')->getValue());
        $this->assertSame('Anulado', $sheet->getCell('H8')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A9')->getValue());
        $this->assertSame(1700.5, $sheet->getCell('E9')->getValue());
    }

    public function test_an_empty_list_keeps_its_heading_and_total(): void
    {
        $sheet = (new DisbursementListSpreadsheet(new Issuer('', ''), new DisbursementList([]), '12/12/2026 09:00', '/nonexistent/logo.png'))->build()->getActiveSheet();

        $this->assertStringStartsWith('0 egresos', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }
}
