<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionInversion;

use App\Pdf\Issuer;
use Modules\Presupuesto\EjecucionGastos\ArbolEjecucionGastos;
use Modules\Presupuesto\EjecucionGastos\CatalogoEjecucion;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosPdf;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosSpreadsheet;
use Modules\Presupuesto\EjecucionGastos\FilaEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionInversion\EjecucionInversion;
use Modules\Presupuesto\EjecucionInversion\FiltrosInversion;
use PHPUnit\Framework\TestCase;

/**
 * El corte por nivel, el total, los encabezados, el PDF y el Excel de la
 * ejecución de inversión.
 */
final class EjecucionInversionTest extends TestCase
{
    /**
     * Dos proyectos del programa 4599 (uno con dos fuentes) y un egreso sin programático.
     *
     * @param  array<string, mixed>  $filtros
     */
    private static function ejecucion(array $filtros = []): EjecucionInversion
    {
        $catalogo = new CatalogoEjecucion(
            sectores: ['45' => 'GOBIERNO TERRITORIAL'],
            programas: ['4599' => 'Fortalecimiento'],
            subprogramas: ['1000' => 'Intersubsectorial'],
            productos: ['4599031' => 'Servicio de archivo', '4599032' => 'Servicio de gestión'],
            programaticos: ['459903100' => 'Archivos organizados', '459903200' => 'Procesos'],
            proyectos: [
                'B1' => ['nombre' => 'Archivo central', 'subprogramas' => ['459903100' => '1000']],
                'B2' => ['nombre' => 'Gestión', 'subprogramas' => ['459903200' => '1000']],
            ],
        );
        $arbol = (new ArbolEjecucionGastos($catalogo, ['16' => 'Administración central'], conSinSubprograma: true))->construir([
            Movimiento::inversion('inicial', 1000, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::inversion('inicial', 300, '459903100', 'B1', '1.3.2', '16', '1', 'CSF', '16'),
            Movimiento::inversion('cdp', 1500, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::inversion('inicial', 500, '459903200', 'B2', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::inversion('egreso', 40, '', '', '1.2.1', '16', '1', 'CSF', '16'),
        ])['inversion'];

        return EjecucionInversion::desde(FiltrosInversion::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']), $arbol, ['21 - Fondo de salud']);
    }

    /**
     * @return list<string>
     */
    private static function filas(EjecucionInversion $ejecucion): array
    {
        return array_map(fn (FilaEjecucion $f): string => $f->tipo.' '.$f->codigo, $ejecucion->filas());
    }

    public function test_sin_nivel_va_hasta_el_proyecto(): void
    {
        $this->assertSame([
            'C ',
            'A 45', 'A 4599', 'A 45991000',
            'A 4599031', 'A 459903100', 'C 459903100-B1', 'C 459903100-B1',
            'A 4599032', 'A 459903200', 'C 459903200-B2',
        ], self::filas(self::ejecucion()));
    }

    /**
     * Las filas del nivel quedan como rubros (tipo C, como la legacy) y lo de debajo no sale.
     */
    public function test_el_nivel_corta_el_arbol_y_deja_sus_filas_como_rubros(): void
    {
        $this->assertSame(['C ', 'C 45'], self::filas(self::ejecucion(['nivel' => '1'])));
        $this->assertSame(['C ', 'A 45', 'A 4599', 'C 45991000'], self::filas(self::ejecucion(['nivel' => '3'])));
        $this->assertSame(['C ', 'A 45', 'A 4599', 'A 45991000', 'C 4599031', 'C 4599032'], self::filas(self::ejecucion(['nivel' => '4'])));

        $programatico = self::ejecucion(['nivel' => '5']);
        $this->assertSame(['C ', 'A 45', 'A 4599', 'A 45991000', 'A 4599031', 'C 459903100', 'A 4599032', 'C 459903200'], self::filas($programatico));
        $this->assertTrue($programatico->filas()[5]->toArray()['alerta'], 'Más disponibilidad que definitivo.');
        $this->assertSame(1300.0, $programatico->filas()[5]->valores->inicial);
    }

    public function test_el_total_es_la_suma_de_los_proyectos_en_cualquier_nivel(): void
    {
        foreach (['0', '1', '3', '5'] as $nivel) {
            $totales = self::ejecucion(['nivel' => $nivel])->totales();
            $this->assertCount(1, $totales);
            $this->assertSame('Total gastos de inversión', $totales[0]['nombre']);
            $this->assertSame(1800.0, $totales[0]['valores']->inicial);
            $this->assertSame(40.0, $totales[0]['valores']->egreso);
        }
    }

    public function test_los_encabezados_describen_el_rango_y_los_filtros(): void
    {
        $this->assertSame('01/01/2025 a 31/12/2025', self::ejecucion()->rango());
        $this->assertSame('Sin filtros', self::ejecucion()->descripcionFiltros());
        $this->assertSame(
            'Sección presupuestal Alcaldía · Vigencia del gasto 1 · CSF · Fuente 1.2.1 · Sectores 45, 12 · Subprograma 45991000 · Hasta subprograma',
            self::ejecucion(['unidad' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'fuentes' => ['1.2.1'], 'sectores' => ['45', '12'], 'subprogramas' => ['45991000'], 'nivel' => '3'])
                ->descripcionFiltros(['unidad' => 'Alcaldía']),
        );
        $this->assertSame('ejecucion-inversion-2025-01-01-2025-12-31.pdf', self::ejecucion()->nombreArchivo('pdf'));
        $this->assertSame(EjecucionInversion::TITULO, self::ejecucion()->titulo());
    }

    public function test_el_pdf_y_el_excel_se_arman(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $pdf = (new EjecucionGastosPdf($issuer, self::ejecucion()))->build()->render()->Output('', 'S');
        $this->assertStringStartsWith('%PDF', $pdf);

        $hoja = (new EjecucionGastosSpreadsheet($issuer, self::ejecucion(['nivel' => '4']), '20/12/2026 10:00'))->build()->getActiveSheet();
        $celdas = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $celdas[] = $hoja->getCell('A'.$fila->getRowIndex())->getValue();
            $celdas[] = $hoja->getCell('D'.$fila->getRowIndex())->getValue();
            $celdas[] = $hoja->getCell('E'.$fila->getRowIndex())->getValue();
        }
        $this->assertSame(mb_strtoupper(EjecucionInversion::TITULO), $hoja->getCell('B3')->getValue());
        $this->assertContains('4599032', $celdas);
        $this->assertNotContains('459903200-B2', $celdas);
        $this->assertContains('Total gastos de inversión', $celdas);
        $this->assertContains('No se pudo leer la sección presupuestal 21 - Fondo de salud: su ejecución no está incluida.', $celdas);
    }
}
