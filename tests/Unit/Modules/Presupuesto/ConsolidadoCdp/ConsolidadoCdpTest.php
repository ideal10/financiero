<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConsolidadoCdp;

use App\Pdf\Issuer;
use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdp;
use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdpPdf;
use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdpSpreadsheet;
use Modules\Presupuesto\ConsolidadoCdp\FilaConsolidadoCdp;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\PagoSinRp;
use PHPUnit\Framework\TestCase;

/**
 * Las filas, los meses y los archivos del reporte de disponibilidades, sin base.
 */
final class ConsolidadoCdpTest extends TestCase
{
    public function test_el_pdf_y_el_excel_se_arman_con_los_totales(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $consolidado = self::consolidado('2025-01-01', '2025-12-31');

        $this->assertSame(['disponibilidad' => 1100.0, 'compromiso' => 650.0, 'saldo' => 450.0, 'obligacion' => 600.0, 'pago' => 500.5], $consolidado->totales());
        $this->assertSame('reporte-disponibilidades-2025-01-01-2025-12-31.xlsx', $consolidado->nombreArchivo('xlsx'));
        $this->assertStringStartsWith('1 egreso del rango por $80.00 sin un RP con rubros: ', $consolidado->notaSinRp());
        $this->assertStringStartsWith('%PDF', (new ConsolidadoCdpPdf($issuer, $consolidado))->build()->render()->Output('', 'S'));

        $hoja = (new ConsolidadoCdpSpreadsheet($issuer, $consolidado, '21/12/2026 10:00'))->build()->getActiveSheet();
        $fila = fn (int $numero): array => array_map(fn (string $columna): mixed => $hoja->getCell($columna.$numero)->getValue(), ['G', 'H', 'I', 'J', 'K']);
        $this->assertSame('Sueldo', $hoja->getCell('C7')->getValue());
        $this->assertEquals([900.0, 650.0, 250.0, 600.0, 500.5], $fila(7));
        $this->assertEquals([1100.0, 650.0, 450.0, 600.0, 500.5], $fila(9));
    }

    public function test_un_anio_muestra_sus_doce_meses(): void
    {
        $meses = self::consolidado('2025-03-01', '2025-04-30')->meses();

        $this->assertCount(12, $meses);
        $this->assertSame(['mes' => 'Marzo', 'cantidad' => 1, 'valor' => 1200.0], $meses[2]);
    }

    /**
     * La legacy juntaba el mismo mes de cada año.
     */
    public function test_varios_anios_muestran_los_meses_del_rango_con_su_anio(): void
    {
        $this->assertSame(['Noviembre 2024', 'Diciembre 2024', 'Enero 2025', 'Febrero 2025'], array_column(self::consolidado('2024-11-15', '2025-02-10')->meses(), 'mes'));
    }

    private static function consolidado(string $inicial, string $final): ConsolidadoCdp
    {
        $fila = static fn (string $rubro, float ...$valores): FilaConsolidadoCdp => new FilaConsolidadoCdp('1', '2025', '2025-03-05', $rubro, 'Sueldo', 'HACIENDA', 'Objeto', ...$valores);

        return new ConsolidadoCdp(
            FiltrosConsolidadoRp::desde(['fecha_inicial' => $inicial, 'fecha_final' => $final]),
            [$fila('2.1.1.01', 1000.0, 900.0, 650.0, 600.0, 500.5), $fila('2.1.1.02', 200.0, 200.0, 0.0, 0.0, 0.0)],
            pagosSinRp: [new PagoSinRp(true, '32', '2025-08-01', 'Nómina', PagoSinRp::SIN_APROBACION, 80.0)],
        );
    }
}
