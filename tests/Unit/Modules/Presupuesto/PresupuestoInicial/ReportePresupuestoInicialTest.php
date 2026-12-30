<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Presupuesto\PresupuestoInicial\ReportePresupuestoInicial;
use Modules\Presupuesto\PresupuestoInicial\ReportePresupuestoInicialPdf;
use Modules\Presupuesto\PresupuestoInicial\ReportePresupuestoInicialSpreadsheet;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use PHPUnit\Framework\TestCase;

/**
 * Las filas, el PDF y el Excel de Inicial de ingresos y de gastos.
 */
final class ReportePresupuestoInicialTest extends TestCase
{
    private static function reporte(): ReportePresupuestoInicial
    {
        return new ReportePresupuestoInicial(CatalogoPresupuestal::Ingresos, '2026', ['1 - VIGENCIA ACTUAL', '2 - RESERVAS'], [[
            'codigo' => '16', 'nombre' => 'Unidad central', 'total' => 1500.0, 'dependencias' => [[
                'codigo' => '16', 'nombre' => 'Administración central', 'total' => 1500.0, 'cuentas' => [
                    ['tipo' => 'A', 'rubro' => '1.1', 'nombre' => 'Ingresos corrientes', 'valor' => 1500.0],
                    ['tipo' => 'C', 'rubro' => '1.1.01-1.2.1-16-1-CSF', 'nombre' => 'Predial -1.2.1-ICLD', 'valor' => 1500.0],
                ],
            ]],
        ]]);
    }

    public function test_las_filas_van_por_unidad_dependencia_y_cuenta(): void
    {
        $this->assertSame([
            ['tipo' => ReportePresupuestoInicial::UNIDAD, 'rubro' => 'Sección 16', 'nombre' => 'Unidad central', 'valor' => 1500.0],
            ['tipo' => ReportePresupuestoInicial::DEPENDENCIA, 'rubro' => 'Dependencia 16', 'nombre' => 'Administración central', 'valor' => 1500.0],
            ['tipo' => ReportePresupuestoInicial::AGRUPACION, 'rubro' => '1.1', 'nombre' => 'Ingresos corrientes', 'valor' => 1500.0],
            ['tipo' => ReportePresupuestoInicial::RUBRO, 'rubro' => '1.1.01-1.2.1-16-1-CSF', 'nombre' => 'Predial -1.2.1-ICLD', 'valor' => 1500.0],
        ], self::reporte()->filas());
        $this->assertSame(1500.0, self::reporte()->total());
        $this->assertSame('1 - VIGENCIA ACTUAL, 2 - RESERVAS', self::reporte()->vigenciasGastoMostradas());
    }

    public function test_el_excel_tiene_las_filas_con_los_valores_como_numeros_y_el_total(): void
    {
        $hoja = (new ReportePresupuestoInicialSpreadsheet(new Issuer('Municipio', '800'), self::reporte(), '20/12/2026 10:00'))->build()->getActiveSheet();
        $fila = ListingSpreadsheet::HEADER_ROW;

        $this->assertSame(['Rubro', 'Nombre', 'Valor'], [$hoja->getCell('A'.$fila)->getValue(), $hoja->getCell('B'.$fila)->getValue(), $hoja->getCell('C'.$fila)->getValue()]);
        $this->assertSame(['Sección 16', 'Unidad central', 1500.0], [$hoja->getCell('A'.($fila + 1))->getValue(), $hoja->getCell('B'.($fila + 1))->getValue(), $hoja->getCell('C'.($fila + 1))->getValue()]);
        $this->assertSame('1.1.01-1.2.1-16-1-CSF', $hoja->getCell('A'.($fila + 4))->getValue());
        $this->assertTrue($hoja->getStyle('A'.($fila + 3))->getFont()->getBold());
        $this->assertSame(['TOTAL', 1500.0], [$hoja->getCell('A'.($fila + 5))->getValue(), $hoja->getCell('C'.($fila + 5))->getValue()]);
    }

    public function test_el_pdf_se_genera(): void
    {
        $pdf = (new ReportePresupuestoInicialPdf(new Issuer('Municipio', '800'), self::reporte(), null, 'jdoe', '10.0.0.1', '20/12/2026 10:00'))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
