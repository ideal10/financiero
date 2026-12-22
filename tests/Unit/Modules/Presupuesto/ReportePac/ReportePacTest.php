<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ReportePac;

use App\Pdf\Issuer;
use Modules\Presupuesto\ReportePac\FilaPac;
use Modules\Presupuesto\ReportePac\FiltrosReportePac;
use Modules\Presupuesto\ReportePac\InvalidReportePac;
use Modules\Presupuesto\ReportePac\ReportePac;
use Modules\Presupuesto\ReportePac\ReportePacPdf;
use Modules\Presupuesto\ReportePac\ReportePacSpreadsheet;
use PHPUnit\Framework\TestCase;

/**
 * Los filtros, los totales y los archivos del reporte PAC.
 */
final class ReportePacTest extends TestCase
{
    private function reporte(string $final = '2025-12-31'): ReportePac
    {
        return new ReportePac(new FiltrosReportePac('2025-01-01', $final, ['1'], ['1.2.1', '1.3.2']), [
            new FilaPac('1.2.1', 'ICLD', ['2025-03' => 100.1, '2025-01' => 50.2], ['2025-03' => 120.3]),
            new FilaPac('1.3.2', 'SGP', [], ['2025-06' => 10.0]),
        ], ['1' => 'Vigencia actual']);
    }

    public function test_solo_tiene_los_meses_con_movimiento_en_orden(): void
    {
        $this->assertSame(['2025-01', '2025-03', '2025-06'], $this->reporte()->meses);
        $this->assertSame('Marzo', $this->reporte()->nombreMes('2025-03'));
    }

    public function test_los_valores_y_los_totales_terminan_en_el_del_rango(): void
    {
        $reporte = $this->reporte();

        $this->assertSame([50.2, 100.1, 0.0, 150.3], $reporte->valores($reporte->filas[0], 'recaudos'));
        $this->assertSame([50.2, -20.2, 0.0, 30.0], $reporte->valores($reporte->filas[0], 'diferencias'));
        $this->assertSame([50.2, -20.2, -10.0, 20.0], $reporte->totales('diferencias'));
        $this->assertSame(['recaudos' => 150.3, 'pagos' => 130.3, 'diferencias' => 20.0], $reporte->resumen());
        $this->assertSame(['mes' => '2025-03', 'nombre' => 'Marzo', 'recaudo' => 100.1, 'pago' => 120.3], $reporte->porMes()[1]);
    }

    public function test_sin_movimientos_todo_es_cero(): void
    {
        $vacio = new ReportePac(new FiltrosReportePac('2025-01-01', '2025-12-31'), []);

        $this->assertSame(['recaudos' => 0.0, 'pagos' => 0.0, 'diferencias' => 0.0], $vacio->resumen());
        $this->assertSame([], $vacio->porMes());
        $this->assertStringStartsWith('%PDF', (new ReportePacPdf(new Issuer('Municipio', '1'), $vacio))->render()->Output('', 'S'));
    }

    public function test_los_filtros_se_validan_y_vuelven_a_la_url(): void
    {
        $filtros = FiltrosReportePac::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-02-01', 'fuentes' => ['1.2.1', '', '1.2.1', ['x']]]);
        $this->assertSame(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-02-01', 'vigencia_gasto' => [], 'fuentes' => ['1.2.1']], $filtros->toQuery());

        try {
            FiltrosReportePac::desde(['fecha_inicial' => '2025-02-01', 'fecha_final' => '2025-01-01', 'vigencia_gasto' => "1' OR 1", 'fuentes' => ["1%'"]]);
            $this->fail('Debía rechazar los filtros.');
        } catch (InvalidReportePac $error) {
            $this->assertSame(['fecha_final', 'vigencia_gasto', 'fuentes'], array_keys($error->errors));
        }
    }

    public function test_el_excel_trae_las_tres_secciones_con_su_total(): void
    {
        $hoja = (new ReportePacSpreadsheet(new Issuer('Municipio', '1'), $this->reporte(), '21/12/2025 10:00'))->build()->getActiveSheet();
        $filas = array_map(fn (array $fila): array => array_values($fila), $hoja->rangeToArray('A6:F18', null, false, false));

        $this->assertSame(['Fuente', 'Nombre', 'Enero', 'Marzo', 'Junio', 'Total'], $filas[0]);
        $this->assertSame(['RECAUDOS', 'PAGOS', 'DIFERENCIAS (RECAUDO - PAGO)'], [$filas[1][0], $filas[5][0], $filas[9][0]]);
        $this->assertEquals(['1.2.1', 'ICLD', 50.2, 100.1, 0.0, 150.3], $filas[2]);
        $this->assertEquals([null, 'Total diferencias (recaudo - pago)', 50.2, -20.2, -10.0, 20.0], $filas[12]);
        $this->assertStringContainsString('Vigencia del gasto: 1 Vigencia actual · Fuentes: 2 elegidas', (string) $hoja->getCell('B4')->getValue());
    }

    public function test_el_pdf_sale_con_doce_meses_y_valores_grandes(): void
    {
        $valores = [];
        foreach (range(1, 12) as $mes) {
            $valores[sprintf('2025-%02d', $mes)] = 19315581822.91;
        }
        $filas = array_map(fn (int $numero): FilaPac => new FilaPac('1.2.3.'.$numero, 'Una fuente con un nombre largo que ocupa más de un renglón', $valores, $valores), range(1, 40));

        $this->assertStringStartsWith('%PDF', (new ReportePacPdf(new Issuer('Municipio', '1'), new ReportePac(new FiltrosReportePac('2025-01-01', '2025-12-31'), $filas)))->render()->Output('', 'S'));
    }
}
