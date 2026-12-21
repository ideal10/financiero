<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosCpc;

use App\Pdf\Issuer;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\EjecucionGastosCpc\EjecucionGastosCpc;
use Modules\Presupuesto\EjecucionGastosCpc\EjecucionGastosCpcPdf;
use Modules\Presupuesto\EjecucionGastosCpc\EjecucionGastosCpcSpreadsheet;
use Modules\Presupuesto\EjecucionGastosCpc\FilaGastosCpc;
use Modules\Presupuesto\EjecucionGastosCpc\FiltrosGastosCpc;
use PHPUnit\Framework\TestCase;

/**
 * Los encabezados, las filas que se envían, el PDF y el Excel de la
 * ejecución de gastos por CPC.
 */
final class EjecucionGastosCpcTest extends TestCase
{
    private static function ejecucion(?FiltrosGastosCpc $filtros = null): EjecucionGastosCpc
    {
        $valores = new ValoresEjecucion(inicial: 1000, cdp: 600, rp: 500);

        return new EjecucionGastosCpc(
            $filtros ?? new FiltrosGastosCpc('2025-01-01', '2025-12-31'),
            [
                new FilaGastosCpc(FilaGastosCpc::MAYOR, '2', 'Gastos', $valores),
                new FilaGastosCpc(FilaGastosCpc::RUBRO, '2.1.2.02.02.006', 'Comercio', $valores, '16', '16', 'ADMINISTRACION CENTRAL', '1', '1.2.1', 'ICLD', 'CSF'),
                new FilaGastosCpc(FilaGastosCpc::CPC, '2.1.2.02.02.006', 'Comercio', new ValoresEjecucion(cdp: 600, rp: 500), '16', '16', 'ADMINISTRACION CENTRAL', '1', '1.2.1', 'ICLD', 'CSF', '62151', 'Comercio al por menor'),
            ],
            $valores,
            ['21 - Fondo de salud'],
        );
    }

    public function test_los_encabezados_describen_el_rango_y_los_filtros(): void
    {
        $this->assertSame('01/01/2025 a 31/12/2025', self::ejecucion()->rango());
        $this->assertSame('Sin filtros', self::ejecucion()->descripcionFiltros());
        $this->assertSame('ejecucion-gastos-cpc-2025-01-01-2025-12-31.xlsx', self::ejecucion()->nombreArchivo('xlsx'));

        $filtros = new FiltrosGastosCpc('2025-01-01', '2025-06-30', unidad: '16', seccion: '16', medioPago: 'SSF', vigenciaGasto: '1', fuentes: ['1.2.1', '1.3.2'], soloBienesYServicios: true);
        $this->assertSame(
            'Sección presupuestal ADMINISTRACIÓN CENTRAL · Dependencia 16 · Vigencia del gasto 1 · SSF · Fuentes 1.2.1, 1.3.2 · Solo bienes y servicios diferentes de activos',
            self::ejecucion($filtros)->descripcionFiltros(['unidad' => 'ADMINISTRACIÓN CENTRAL']),
        );
    }

    public function test_la_fila_se_envia_con_su_sangria_y_sus_marcas(): void
    {
        [$mayor, $rubro, $cpc] = array_map(fn (FilaGastosCpc $fila): array => $fila->toArray(), self::ejecucion()->filas);

        $this->assertSame([0, false], [$mayor['profundidad'], $mayor['bienes_servicios']]);
        $this->assertSame([5, true, 400.0], [$rubro['profundidad'], $rubro['bienes_servicios'], $rubro['valores']['saldo']]);
        $this->assertSame([6, '62151', 'Comercio al por menor'], [$cpc['profundidad'], $cpc['cpc'], $cpc['nombre_cpc']]);
    }

    public function test_la_celda_de_la_fuente_del_pdf_lleva_su_nombre(): void
    {
        $this->assertSame("1.2.1\nICLD\n16 · 1 · CSF", EjecucionGastosCpcPdf::celdaFuente(self::ejecucion()->filas[1]));
    }

    /**
     * El desglose por CPC lleva solo la ejecución: ni presupuesto ni saldo.
     */
    public function test_el_pdf_y_el_excel_se_arman(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $pdf = (new EjecucionGastosCpcPdf($issuer, self::ejecucion()))->build()->render()->Output('', 'S');
        $this->assertStringStartsWith('%PDF', $pdf);

        $hoja = (new EjecucionGastosCpcSpreadsheet($issuer, self::ejecucion(), '20/12/2026 10:00'))->build()->getActiveSheet();
        $this->assertSame('Ejecución de gastos CPC', $hoja->getTitle());
        $filas = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $indice = $fila->getRowIndex();
            $filas[] = array_map(fn (string $columna): mixed => $hoja->getCell($columna.$indice)->getValue(), ['A', 'F', 'J', 'K', 'L', 'Q', 'R', 'V']);
        }
        $rubro = array_values(array_filter($filas, fn (array $fila): bool => $fila[1] === 'C'))[0];
        $cpc = array_values(array_filter($filas, fn (array $fila): bool => $fila[1] === 'P'))[0];
        $this->assertSame([1000, 600, 400], [(int) $rubro[4], (int) $rubro[6], (int) $rubro[7]]);
        $this->assertSame(['62151', 'Comercio al por menor', 600], [(string) $cpc[2], $cpc[3], (int) $cpc[6]]);
        $this->assertContains($cpc[4], [null, ''], 'El CPC no lleva presupuesto.');
        $this->assertContains($cpc[7], [null, ''], 'El CPC no lleva saldo.');
        $this->assertContains('No se pudo leer la sección presupuestal 21 - Fondo de salud: su ejecución no está incluida.', array_column($filas, 0));
    }
}
