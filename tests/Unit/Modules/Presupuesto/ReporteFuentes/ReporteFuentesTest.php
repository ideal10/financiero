<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ReporteFuentes;

use App\Pdf\Issuer;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;
use Modules\Presupuesto\ReporteFuentes\FilaFuente;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentes;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentesPdf;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentesSpreadsheet;
use Modules\Presupuesto\ReportePac\FiltrosReportePac;
use PHPUnit\Framework\TestCase;

final class ReporteFuentesTest extends TestCase
{
    private function reporte(): ReporteFuentes
    {
        return new ReporteFuentes(new FiltrosReportePac('2025-01-01', '2025-12-31', ['1']), [
            new FilaFuente('1.2.1', 'ICLD', '1', 'Vigencia actual', new ValoresIngresos(100.1, 20, 5, 90), new ValoresEjecucion(inicial: 100.1, adicion: 20, reduccion: 5, credito: 7, contracredito: 7, egreso: 60.5)),
            new FilaFuente('1.3.2', 'SGP', '1', 'Vigencia actual', new ValoresIngresos(50, recaudo: 10), new ValoresEjecucion(inicial: 40, egreso: 15)),
        ], ['1' => 'Vigencia actual']);
    }

    public function test_marca_las_parejas_distintas_y_la_diferencia_negativa(): void
    {
        [$cuadra, $descuadra] = $this->reporte()->filas;

        $this->assertSame([], ReporteFuentes::descuadres($cuadra->valores()));
        $this->assertSame(['inicial_ingresos', 'inicial_gastos', 'definitivo_ingresos', 'definitivo_gastos', 'diferencia'], ReporteFuentes::descuadres($descuadra->valores()));
    }

    public function test_totales_por_columna(): void
    {
        $totales = $this->reporte()->totales();

        $this->assertSame(array_keys(ReporteFuentes::COLUMNAS), array_keys($totales));
        $this->assertSame([150.1, 140.1, 165.1, 155.1, 100.0, 75.5, 24.5], [$totales['inicial_ingresos'], $totales['inicial_gastos'], $totales['definitivo_ingresos'], $totales['definitivo_gastos'], $totales['recaudo'], $totales['pago'], $totales['diferencia']]);
    }

    public function test_el_excel_trae_las_filas_y_el_total(): void
    {
        $hoja = (new ReporteFuentesSpreadsheet(new Issuer('Municipio', '1'), $this->reporte(), '01/01/2026'))->build()->getActiveSheet();
        $filas = array_filter($hoja->toArray(null, false, false), fn (array $fila): bool => in_array('ICLD', $fila, true) || in_array('Total', $fila, true));

        $this->assertCount(2, $filas);
        $this->assertStringContainsString('Vigencia del gasto: 1 Vigencia actual · Fuentes: Todas', (string) $hoja->getCell('B4')->getValue());
    }

    public function test_el_pdf_se_arma(): void
    {
        $this->assertStringStartsWith('%PDF', (new ReporteFuentesPdf(new Issuer('Municipio', '1'), $this->reporte()))->build()->render()->Output('', 'S'));
    }
}
