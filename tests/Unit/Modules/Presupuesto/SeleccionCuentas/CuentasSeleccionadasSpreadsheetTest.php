<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SeleccionCuentas;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use Modules\Presupuesto\SeleccionCuentas\CuentasSeleccionadasSpreadsheet;
use PHPUnit\Framework\TestCase;

final class CuentasSeleccionadasSpreadsheetTest extends TestCase
{
    public function test_una_fila_por_cuenta_con_las_de_agrupacion_en_negrilla(): void
    {
        $excel = new CuentasSeleccionadasSpreadsheet(new Issuer('Municipio', '800'), CatalogoPresupuestal::Ingresos, '16', [
            ['codigo' => '1.1', 'nombre' => 'Tributarios', 'tipo' => 'A', 'nivel' => 2],
            ['codigo' => '1.1.01', 'nombre' => 'Predial', 'tipo' => 'C', 'nivel' => 3],
        ], '20/12/2026 10:00');
        $hoja = $excel->build()->getActiveSheet();
        $fila = ListingSpreadsheet::HEADER_ROW;

        self::assertSame('catalogo_cuentas_ingresos_entidad.xlsx', $excel->fileName());
        self::assertSame(['Código', 'Nombre', 'Tipo'], [$hoja->getCell('A'.$fila)->getValue(), $hoja->getCell('B'.$fila)->getValue(), $hoja->getCell('C'.$fila)->getValue()]);
        self::assertSame(['1.1', 'Tributarios', 'Agrupación'], [$hoja->getCell('A'.($fila + 1))->getValue(), $hoja->getCell('B'.($fila + 1))->getValue(), $hoja->getCell('C'.($fila + 1))->getValue()]);
        self::assertTrue($hoja->getStyle('A'.($fila + 1))->getFont()->getBold());
        self::assertSame(['1.1.01', 'Captura'], [$hoja->getCell('A'.($fila + 2))->getValue(), $hoja->getCell('C'.($fila + 2))->getValue()]);
        self::assertFalse($hoja->getStyle('A'.($fila + 2))->getFont()->getBold());
    }
}
