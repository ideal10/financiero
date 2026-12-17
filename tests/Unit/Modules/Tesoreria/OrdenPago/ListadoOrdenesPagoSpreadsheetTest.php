<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OrdenPago;

use App\Pdf\Issuer;
use Modules\Tesoreria\OrdenPago\ListadoOrdenesPago;
use Modules\Tesoreria\OrdenPago\ListadoOrdenesPagoSpreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class ListadoOrdenesPagoSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_payment_order_under_its_heading_with_the_total(): void
    {
        $list = ListadoOrdenesPago::fromScreen([
            ['id_orden' => '14478', 'vigencia' => '2026', 'id_rp' => '0812', 'nombre' => 'NURY ROMERO', 'conceptorden' => 'Tercer pago CPS 165', 'valorrp' => '1000.25', 'fecha' => '11/11/2026', 'estado' => 'S'],
            ['id_orden' => '14479', 'vigencia' => '2026', 'id_rp' => '0813', 'nombre' => 'ANA PEREZ', 'conceptorden' => 'Anticipo', 'valorrp' => 500, 'fecha' => '12/11/2026', 'estado' => 'P'],
        ]);

        $sheet = (new ListadoOrdenesPagoSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $list, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('LIQUIDACIONES CXP', $sheet->getCell('B3')->getValue());
        $this->assertSame('2 liquidaciones   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Orden de pago', 'Vigencia', 'Número RP', 'Tercero', 'Detalle', 'Valor', 'Fecha', 'Estado'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertSame('0812', $sheet->getCell('C7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C7')->getDataType());
        $this->assertSame(1000.25, $sheet->getCell('F7')->getValue());
        $this->assertSame('11/11/2026', $sheet->getCell('G7')->getFormattedValue());
        $this->assertSame('Pagado', $sheet->getCell('H8')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A9')->getValue());
        $this->assertSame(1500.25, $sheet->getCell('F9')->getValue());
    }

    public function test_an_empty_list_keeps_its_heading_and_total(): void
    {
        $sheet = (new ListadoOrdenesPagoSpreadsheet(new Issuer('', ''), new ListadoOrdenesPago([]), '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('0 liquidaciones', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }
}
