<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CatalogoCuentas;

use Modules\Contabilidad\CatalogoCuentas\CatalogoCuentasFilters;
use Modules\Contabilidad\CatalogoCuentas\CatalogoCuentasSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class CatalogoCuentasSpreadsheetTest extends TestCase
{
    public function test_the_sheet_lists_the_accounts_under_the_entity_and_the_filters(): void
    {
        $accounts = [
            ['code' => '1110', 'name' => 'DEPÓSITOS', 'nature' => 'DEBITO', 'type' => 'Mayor', 'status' => 'S'],
            ['code' => '0111005001', 'name' => 'BANCO UNO', 'nature' => 'DEBITO', 'type' => 'Auxiliar', 'status' => 'S'],
            ['code' => '111005002', 'name' => 'BANCO VIEJO', 'nature' => 'DEBITO', 'type' => 'AUXILIAR', 'status' => 'N'],
        ];
        $filters = new CatalogoCuentasFilters(name: 'banco');

        $sheet = (new CatalogoCuentasSpreadsheet(new Issuer('Municipio', '800'), $filters, $accounts, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('Municipio', $sheet->getCell('B1')->getValue());
        $this->assertSame('CATÁLOGO DE CUENTAS NICSP', $sheet->getCell('B3')->getValue());
        $this->assertSame('Catálogo con auxiliares   ·   Nombre: banco   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Número cuenta', 'Descripción', 'Tipo cuenta', 'Naturaleza', 'Estado'], $sheet->rangeToArray('A6:E6', null, false, false)[0]);
        $this->assertSame('D0FAE5', $sheet->getStyle('A6')->getFill()->getStartColor()->getRGB());
        $this->assertSame(['1110', 'DEPÓSITOS', 'Mayor', 'DEBITO', 'Activo'], $sheet->rangeToArray('A7:E7', null, false, false)[0]);
        $this->assertSame(['0111005001', 'BANCO UNO', 'Auxiliar', 'DEBITO', 'Activo'], $sheet->rangeToArray('A8:E8', null, false, false)[0]);
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A8')->getDataType());
        $this->assertSame('Inactivo', $sheet->getCell('E9')->getValue());
        $this->assertSame('64748B', $sheet->getStyle('A9')->getFont()->getColor()->getRGB());
        $this->assertSame('64748B', $sheet->getStyle('E9')->getFont()->getColor()->getRGB());
        $this->assertTrue($sheet->getStyle('A7')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('A8')->getFont()->getBold());
        $this->assertSame('TOTAL 3 CUENTAS', $sheet->getCell('A10')->getValue());
        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('A6:E9', $sheet->getAutoFilter()->getRange());
    }

    public function test_an_empty_search_still_has_its_heading_and_total(): void
    {
        $sheet = (new CatalogoCuentasSpreadsheet(new Issuer('Municipio', '800'), new CatalogoCuentasFilters(withAuxiliariesOnly: false), [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('Todas las cuentas   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL 0 CUENTAS', $sheet->getCell('A7')->getValue());
        $this->assertSame('', $sheet->getAutoFilter()->getRange());
    }
}
