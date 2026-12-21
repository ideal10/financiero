<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastos;

use App\Pdf\Issuer;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastos;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosPdf;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosSpreadsheet;
use Modules\Presupuesto\EjecucionGastos\FilaEjecucion;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use PHPUnit\Framework\TestCase;

/**
 * Los totales, los encabezados, el PDF y el Excel de la ejecución de gastos.
 */
final class EjecucionGastosTest extends TestCase
{
    private static function ejecucion(?FiltrosEjecucion $filtros = null): EjecucionGastos
    {
        $fila = fn (string $clase, string $tipo, string $codigo, ValoresEjecucion $valores): FilaEjecucion => new FilaEjecucion($clase, $tipo, FilaEjecucion::CUENTA, 0, $codigo, 'Nombre '.$codigo, $valores, fuente: '1.2.1', nombreFuente: 'ICLD', seccion: '16', vigenciaGasto: '1', medioPago: 'CSF', unidad: '16');

        return new EjecucionGastos(
            $filtros ?? new FiltrosEjecucion('2025-01-01', '2025-12-31'),
            [
                $fila('funcionamiento', 'A', '2', new ValoresEjecucion(inicial: 1000, cdp: 800)),
                $fila('funcionamiento', 'C', '2.1.1.01', new ValoresEjecucion(inicial: 1000, cdp: 800)),
            ],
            [
                $fila('inversion', 'A', '45', new ValoresEjecucion(inicial: 500, cdp: 600)),
                $fila('inversion', 'C', '459903100-B1', new ValoresEjecucion(inicial: 500, cdp: 600)),
            ],
            ['21 - Fondo de salud'],
        );
    }

    public function test_los_totales_suman_los_rubros(): void
    {
        $totales = self::ejecucion()->totales();

        $this->assertSame(['Total gastos', 'Total gastos de funcionamiento, servicio de la deuda', 'Total gastos de inversión'], array_column($totales, 'nombre'));
        $this->assertSame(1500.0, $totales[0]['valores']->inicial);
        $this->assertSame(1400.0, $totales[0]['valores']->cdp);
        $this->assertSame(1000.0, $totales[1]['valores']->inicial);
        $this->assertSame(-100.0, $totales[2]['valores']->saldo());
        $this->assertCount(4, self::ejecucion()->filas());
    }

    public function test_sin_filas_de_una_clase_no_lleva_su_total(): void
    {
        $ejecucion = new EjecucionGastos(new FiltrosEjecucion('2025-01-01', '2025-12-31'), [], []);

        $this->assertSame(['Total gastos'], array_column($ejecucion->totales(), 'nombre'));
        $this->assertTrue($ejecucion->total()->vacio());
    }

    public function test_los_encabezados_describen_el_rango_y_los_filtros(): void
    {
        $this->assertSame('01/01/2025 a 31/12/2025', self::ejecucion()->rango());
        $this->assertSame('Sin filtros', self::ejecucion()->descripcionFiltros());
        $this->assertSame('ejecucion-gastos-2025-01-01-2025-12-31.xlsx', self::ejecucion()->nombreArchivo('xlsx'));

        $filtros = new FiltrosEjecucion('2025-01-01', '2025-06-30', seccion: '16', medioPago: 'CSF', vigenciaGasto: '1', tipoGasto: '2.3', fuentes: ['1.2.1', '1.3.2']);
        $this->assertSame(
            'Dependencia 16 - Administración · Vigencia del gasto 1 · Tipo 2.3 · CSF · Fuentes 1.2.1, 1.3.2',
            self::ejecucion($filtros)->descripcionFiltros(['seccion' => '16 - Administración']),
        );
        $this->assertSame(
            'Sección presupuestal ADMINISTRACIÓN CENTRAL',
            self::ejecucion(new FiltrosEjecucion('2025-01-01', '2025-06-30', unidad: '16'))->descripcionFiltros(['unidad' => 'ADMINISTRACIÓN CENTRAL']),
        );
    }

    /**
     * En el PDF la fuente lleva su nombre debajo del código (recortado), y luego la dependencia, la vigencia del gasto y el medio.
     */
    public function test_la_celda_de_la_fuente_del_pdf_lleva_su_nombre(): void
    {
        $fila = fn (string $fuente, string $nombre, string $seccion): FilaEjecucion => new FilaEjecucion('inversion', 'C', FilaEjecucion::PROYECTO, 0, 'x', 'x', new ValoresEjecucion(), fuente: $fuente, nombreFuente: $nombre, seccion: $seccion, vigenciaGasto: $seccion === '' ? '' : '1', medioPago: $seccion === '' ? '' : 'CSF');

        $this->assertSame("1.2.1\nICLD\n16 · 1 · CSF", EjecucionGastosPdf::celdaFuente($fila('1.2.1', 'ICLD', '16')));
        $this->assertSame("1.9.9\n16 · 1 · CSF", EjecucionGastosPdf::celdaFuente($fila('1.9.9', '', '16')));
        $this->assertSame(70, mb_strlen(explode("\n", EjecucionGastosPdf::celdaFuente($fila('1.2.1', str_repeat('Sistema general de participaciones ', 5), '16')))[1]));
        $this->assertSame('', EjecucionGastosPdf::celdaFuente($fila('', '', '')));
    }

    public function test_el_pdf_y_el_excel_se_arman(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $pdf = (new EjecucionGastosPdf($issuer, self::ejecucion()))->build()->render()->Output('', 'S');
        $this->assertStringStartsWith('%PDF', $pdf);

        $hoja = (new EjecucionGastosSpreadsheet($issuer, self::ejecucion(), '20/12/2026 10:00'))->build()->getActiveSheet();
        $this->assertSame('Ejecución de gastos', $hoja->getTitle());
        $rubros = [];
        $notas = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $rubros[] = $hoja->getCell('D'.$fila->getRowIndex())->getValue();
            $notas[] = $hoja->getCell('A'.$fila->getRowIndex())->getValue();
        }
        $this->assertContains('459903100-B1', $rubros);
        $this->assertContains('No se pudo leer la sección presupuestal 21 - Fondo de salud: su ejecución no está incluida.', $notas);
    }
}
