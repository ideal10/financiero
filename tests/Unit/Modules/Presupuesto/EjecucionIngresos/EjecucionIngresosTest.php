<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresos;

use App\Pdf\Issuer;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresos;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosPdf;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosSpreadsheet;
use Modules\Presupuesto\EjecucionIngresos\FilaIngresos;
use Modules\Presupuesto\EjecucionIngresos\FiltrosIngresos;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;
use PHPUnit\Framework\TestCase;

/**
 * Los encabezados, el PDF y el Excel de la ejecución de ingresos.
 */
final class EjecucionIngresosTest extends TestCase
{
    private static function ejecucion(?FiltrosIngresos $filtros = null): EjecucionIngresos
    {
        $valores = new ValoresIngresos(inicial: 1000, recaudo: 600);

        return new EjecucionIngresos(
            $filtros ?? new FiltrosIngresos('2025-01-01', '2025-12-31'),
            [
                new FilaIngresos(FilaIngresos::MAYOR, '1', 'Ingresos', $valores),
                new FilaIngresos(FilaIngresos::RUBRO, '1.1.02.05.001', 'Servicios', $valores, '16', '16', 'ADMINISTRACION CENTRAL', '1', '1.2.1', 'ICLD', 'CSF'),
                new FilaIngresos(FilaIngresos::CPC, '1.1.02.05.001', 'Servicios', ValoresIngresos::de('recaudo', 600), '16', '16', 'ADMINISTRACION CENTRAL', '1', '1.2.1', 'ICLD', 'CSF', '72252', 'Arrendamiento'),
            ],
            $valores,
            ['21 - Fondo de salud'],
        );
    }

    public function test_los_encabezados_describen_el_rango_y_los_filtros(): void
    {
        $this->assertSame('01/01/2025 a 31/12/2025', self::ejecucion()->rango());
        $this->assertSame('Sin filtros', self::ejecucion()->descripcionFiltros());
        $this->assertSame('ejecucion-ingresos-2025-01-01-2025-12-31.pdf', self::ejecucion()->nombreArchivo('pdf'));

        $filtros = new FiltrosIngresos('2025-01-01', '2025-06-30', unidad: '16', seccion: '16', medioPago: 'SSF', vigenciaGasto: '2', fuentes: ['1.2.1', '1.3.2'], clasificador: '7', nivel: '4');
        $this->assertSame(
            'Sección presupuestal ADMINISTRACIÓN CENTRAL · Dependencia 16 · Vigencia del gasto 2 · Clasificador Predial · SSF · Fuentes 1.2.1, 1.3.2 · Hasta el nivel 4',
            self::ejecucion($filtros)->descripcionFiltros(['unidad' => 'ADMINISTRACIÓN CENTRAL', 'clasificador' => 'Predial']),
        );
        $this->assertSame('Fuente 1.2.1', self::ejecucion(new FiltrosIngresos('2025-01-01', '2025-06-30', fuentes: ['1.2.1']))->descripcionFiltros());
    }

    public function test_la_fila_se_envia_con_su_nivel_y_su_sangria(): void
    {
        $filas = self::ejecucion()->filas;

        $this->assertSame([1, 0], [$filas[0]->toArray()['nivel'], $filas[0]->toArray()['profundidad']]);
        $this->assertSame([5, 4], [$filas[1]->toArray()['nivel'], $filas[1]->toArray()['profundidad']]);
        $this->assertSame([5, 5], [$filas[2]->toArray()['nivel'], $filas[2]->toArray()['profundidad']]);
    }

    public function test_la_celda_de_la_fuente_del_pdf_lleva_su_nombre(): void
    {
        $this->assertSame("1.2.1\nICLD\n16 · 1 · CSF", EjecucionIngresosPdf::celdaFuente(self::ejecucion()->filas[1]));
        $this->assertSame('', EjecucionIngresosPdf::celdaFuente(self::ejecucion()->filas[0]));
    }

    /**
     * El desglose por CPC lleva solo el recaudo: ni definitivo, ni saldo, ni porcentaje.
     */
    public function test_el_pdf_y_el_excel_se_arman(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $pdf = (new EjecucionIngresosPdf($issuer, self::ejecucion()))->build()->render()->Output('', 'S');
        $this->assertStringStartsWith('%PDF', $pdf);

        $hoja = (new EjecucionIngresosSpreadsheet($issuer, self::ejecucion(), '20/12/2026 10:00'))->build()->getActiveSheet();
        $this->assertSame('Ejecución de ingresos', $hoja->getTitle());
        $filas = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $indice = $fila->getRowIndex();
            $filas[] = [$hoja->getCell('F'.$indice)->getValue(), $hoja->getCell('L'.$indice)->getValue(), $hoja->getCell('Q'.$indice)->getValue(), $hoja->getCell('R'.$indice)->getValue(), $hoja->getCell('T'.$indice)->getValue(), $hoja->getCell('A'.$indice)->getValue()];
        }
        $rubro = array_values(array_filter($filas, fn (array $fila): bool => $fila[0] === 'C'))[0];
        $cpc = array_values(array_filter($filas, fn (array $fila): bool => $fila[0] === 'P'))[0];
        $this->assertSame([1000, 600, 0.6], [(int) $rubro[2], (int) $rubro[3], $rubro[4]]);
        $this->assertSame(['72252', 600], [(string) $cpc[1], (int) $cpc[3]]);
        $this->assertContains($cpc[2], [null, ''], 'El CPC no lleva definitivo.');
        $this->assertContains($cpc[4], [null, ''], 'El CPC no lleva porcentaje.');
        $this->assertContains('No se pudo leer la sección presupuestal 21 - Fondo de salud: su ejecución no está incluida.', array_column($filas, 5));
    }
}
