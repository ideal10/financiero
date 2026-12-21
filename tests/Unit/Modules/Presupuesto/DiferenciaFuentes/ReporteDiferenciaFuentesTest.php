<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\DiferenciaFuentes;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Presupuesto\DiferenciaFuentes\ReporteDiferenciaFuentes;
use Modules\Presupuesto\DiferenciaFuentes\ReporteDiferenciaFuentesPdf;
use Modules\Presupuesto\DiferenciaFuentes\ReporteDiferenciaFuentesSpreadsheet;
use PHPUnit\Framework\TestCase;

/**
 * El reporte de Diferencia entre fuentes de financiamiento, armado desde el
 * resumen de ResumenPresupuestoInicialQuery (probado en su propia prueba).
 */
final class ReporteDiferenciaFuentesTest extends TestCase
{
    /**
     * @param  list<string>  $sinLeer
     */
    private static function reporte(array $sinLeer = []): ReporteDiferenciaFuentes
    {
        return ReporteDiferenciaFuentes::fromResumen('2026', [
            'ingresos' => 1500.0,
            'funcionamiento' => 800.26,
            'inversion' => 550.0,
            'gastos' => 1350.26,
            'diferencia' => 149.74,
            'fuentes' => [
                ['codigo' => '1.2.1', 'nombre' => 'ICLD', 'ingresos' => 1000.0, 'funcionamiento' => 800.26, 'inversion' => 0.0, 'gastos' => 800.26, 'diferencia' => 199.74],
                ['codigo' => '1.3.2', 'nombre' => 'SGP', 'ingresos' => 500.0, 'funcionamiento' => 0.0, 'inversion' => 500.0, 'gastos' => 500.0, 'diferencia' => 0.0],
                ['codigo' => '1.4', 'nombre' => '', 'ingresos' => 0.0, 'funcionamiento' => 0.0, 'inversion' => 50.0, 'gastos' => 50.0, 'diferencia' => -50.0],
            ],
            'fuentes_descuadradas' => 2,
            'sin_leer' => $sinLeer,
        ]);
    }

    public function test_toma_los_totales_y_las_fuentes_del_resumen(): void
    {
        $reporte = self::reporte();

        $this->assertSame([1500.0, 800.26, 550.0, 1350.26, 149.74, 2], [$reporte->ingresos, $reporte->funcionamiento, $reporte->inversion, $reporte->gastos, $reporte->diferencia, $reporte->descuadradas]);
        $this->assertSame(['1.2.1', '1.3.2', '1.4'], array_column($reporte->fuentes, 'codigo'));
    }

    public function test_una_fuente_cuadra_solo_con_diferencia_cero(): void
    {
        $this->assertFalse(ReporteDiferenciaFuentes::descuadrada(['diferencia' => 0.0]));
        $this->assertFalse(ReporteDiferenciaFuentes::descuadrada(['diferencia' => 0.004]));
        $this->assertTrue(ReporteDiferenciaFuentes::descuadrada(['diferencia' => 0.01]));
        $this->assertTrue(ReporteDiferenciaFuentes::descuadrada(['diferencia' => -50.0]));
    }

    public function test_el_estado_dice_cuantas_fuentes_no_cuadran(): void
    {
        $this->assertSame('2 descuadradas', self::reporte()->estado());
        $this->assertSame('Sin captura', ReporteDiferenciaFuentes::fromResumen('2030', [
            'ingresos' => 0.0, 'funcionamiento' => 0.0, 'inversion' => 0.0, 'gastos' => 0.0, 'diferencia' => 0.0,
            'fuentes' => [], 'fuentes_descuadradas' => 0, 'sin_leer' => [],
        ])->estado());
        $this->assertSame('Todas cuadran', ReporteDiferenciaFuentes::fromResumen('2026', [
            'ingresos' => 5.0, 'funcionamiento' => 5.0, 'inversion' => 0.0, 'gastos' => 5.0, 'diferencia' => 0.0,
            'fuentes' => [['codigo' => '1', 'nombre' => 'X', 'ingresos' => 5.0, 'funcionamiento' => 5.0, 'inversion' => 0.0, 'gastos' => 5.0, 'diferencia' => 0.0]],
            'fuentes_descuadradas' => 0, 'sin_leer' => [],
        ])->estado());
    }

    public function test_conserva_el_nombre_de_archivo_de_la_legacy(): void
    {
        $this->assertSame('comparativo_fuentes_2026.pdf', self::reporte()->nombreArchivo('pdf'));
        $this->assertSame('comparativo_fuentes_2026.xlsx', self::reporte()->nombreArchivo('xlsx'));
    }

    public function test_avisa_las_bases_que_no_se_pudieron_leer(): void
    {
        $this->assertSame('', self::reporte()->notaSinLeer());
        $this->assertSame('No se pudo leer la base de 21 - Hospital: sus gastos no están incluidos.', self::reporte(['21 - Hospital'])->notaSinLeer());
    }

    public function test_el_pdf_se_arma(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');

        $this->assertStringStartsWith('%PDF', (new ReporteDiferenciaFuentesPdf($issuer, self::reporte(['21 - Hospital'])))->build()->render()->Output('', 'S'));
    }

    public function test_el_excel_trae_una_fila_por_fuente_con_los_valores_como_numeros_y_el_total(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $hoja = (new ReporteDiferenciaFuentesSpreadsheet($issuer, self::reporte(['21 - Hospital']), '20/12/2026 10:00'))->build()->getActiveSheet();

        $this->assertSame('Fuentes', $hoja->getTitle());
        $primera = ListingSpreadsheet::HEADER_ROW + 1;
        $this->assertSame(['1.2.1', 'ICLD', 1000.0, 800.26, 0.0, 800.26, 199.74], array_map(
            fn (string $columna): mixed => $hoja->getCell($columna.$primera)->getValue(),
            ['A', 'B', 'C', 'D', 'E', 'F', 'G'],
        ));
        $this->assertEquals(-50.0, $hoja->getCell('G'.($primera + 2))->getValue());
        $textos = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $textos[] = (string) $hoja->getCell('A'.$fila->getRowIndex())->getValue();
        }
        $this->assertContains('TOTAL', $textos);
        $this->assertContains('No se pudo leer la base de 21 - Hospital: sus gastos no están incluidos.', $textos);
        $this->assertEquals(149.74, $hoja->getCell('G'.($primera + 3))->getValue(), 'El total va bajo cada columna.');
    }
}
