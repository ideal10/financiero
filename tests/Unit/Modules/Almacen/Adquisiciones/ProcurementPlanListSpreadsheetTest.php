<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\ProcurementPlanList;
use Modules\Almacen\Adquisiciones\ProcurementPlanListSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class ProcurementPlanListSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_entry_under_its_heading_with_the_totals(): void
    {
        $list = ProcurementPlanList::fromScreen([
            ['codigo' => '012', 'descripcion' => 'Compra de papelería', 'fecha' => '2026-02-01', 'duracion_estimada' => 3, 'dias' => 15, 'nombre_modalidad' => 'Contratación directa', 'nombre_fuente' => 'Recursos propios', 'valor_estimado' => '1500000', 'valor_vigencia' => '1000000', 'contacto_respon' => 'DIANA DUQUE', 'codigos_unspsc' => '44121600-44122000'],
            ['codigo' => '013', 'descripcion' => 'Mantenimiento de vías', 'fecha' => '2026-03-01', 'duracion_estimada' => 1, 'dias' => 0, 'valor_estimado' => 250000.5, 'valor_vigencia' => 250000.5],
        ]);

        $sheet = (new ProcurementPlanListSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $list, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('PLAN ANUAL DE ADQUISICIONES', $sheet->getCell('B3')->getValue());
        $this->assertSame('2 adquisiciones   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Código', 'Descripción', 'Fecha inicio', 'Duración estimada', 'Modalidad', 'Fuente', 'Valor estimado', 'Valor estimado vigencia actual', 'Códigos UNSPSC', 'Responsable'],
            $sheet->rangeToArray('A6:J6', null, false, false)[0],
        );
        $this->assertSame('012', $sheet->getCell('A7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A7')->getDataType());
        $this->assertSame('01/02/2026', $sheet->getCell('C7')->getFormattedValue());
        $this->assertSame('3 meses y 15 días', $sheet->getCell('D7')->getValue());
        $this->assertSame(1500000.0, $sheet->getCell('G7')->getValue());
        $this->assertSame('44121600, 44122000', $sheet->getCell('I7')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A9')->getValue());
        $this->assertSame([1750000.5, 1250000.5], [$sheet->getCell('G9')->getValue(), $sheet->getCell('H9')->getValue()]);
    }

    public function test_an_empty_list_keeps_its_heading_and_totals(): void
    {
        $sheet = (new ProcurementPlanListSpreadsheet(new Issuer('', ''), new ProcurementPlanList([]), '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('0 adquisiciones', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }
}
