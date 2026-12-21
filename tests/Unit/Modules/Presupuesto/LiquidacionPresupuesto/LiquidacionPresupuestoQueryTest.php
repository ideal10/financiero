<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\LiquidacionPresupuesto;

use App\Pdf\Issuer;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\LiquidacionPresupuesto\LiquidacionPresupuesto;
use Modules\Presupuesto\LiquidacionPresupuesto\LiquidacionPresupuestoPdf;
use Modules\Presupuesto\LiquidacionPresupuesto\LiquidacionPresupuestoQuery;
use Modules\Presupuesto\LiquidacionPresupuesto\LiquidacionPresupuestoSpreadsheet;
use Modules\Presupuesto\PresupuestoInicial\ResumenPresupuestoInicialQuery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * La liquidación del presupuesto inicial: lo capturado por base y
 * dependencia, con las cuentas mayores y los proyectos, y los actos que la
 * pueden liquidar.
 */
final class LiquidacionPresupuestoQueryTest extends TestCase
{
    use LiquidacionDatabase;

    protected function setUp(): void
    {
        $this->liquidacionDatabase();
    }

    private function query(bool $conRed = false): LiquidacionPresupuestoQuery
    {
        return new LiquidacionPresupuestoQuery($this->db, $this->secciones($conRed));
    }

    public function test_cada_dependencia_trae_sus_ingresos_funcionamiento_e_inversion(): void
    {
        $liquidacion = $this->query()->liquidacion('2026');

        $this->assertSame([
            ['base' => 'Alcaldía', 'codigo' => '16', 'nombre' => 'ADMINISTRACION CENTRAL', 'ingresos' => 600.0, 'funcionamiento' => 500.0, 'inversion' => 100.0, 'gastos' => 600.0],
            ['base' => 'Alcaldía', 'codigo' => '21', 'nombre' => 'FONDO LOCAL DE SALUD', 'ingresos' => 400.0, 'funcionamiento' => 0.0, 'inversion' => 400.0, 'gastos' => 400.0],
        ], $liquidacion->dependencias(), 'El nombre es el de la vigencia; el rubro que suma cero, el proyecto anulado y 2025 no cuentan.');
        $this->assertSame(['ingresos' => 1000.0, 'funcionamiento' => 500.0, 'inversion' => 500.0, 'gastos' => 1000.0, 'diferencia' => 0.0], $liquidacion->totales());
        $this->assertFalse($liquidacion->red);
    }

    public function test_los_totales_son_los_del_resumen_del_presupuesto_inicial(): void
    {
        $totales = $this->query(conRed: true)->liquidacion('2026')->totales();
        $resumen = (new ResumenPresupuestoInicialQuery($this->db, $this->secciones(conRed: true)))->resumen('2026');

        $this->assertSame([$resumen['ingresos'], $resumen['funcionamiento'], $resumen['inversion'], $resumen['gastos'], $resumen['diferencia']], array_values($totales));
    }

    public function test_las_cuentas_mayores_con_valor_van_antes_de_sus_rubros_con_su_suma(): void
    {
        $filas = $this->query()->liquidacion('2026')->filas();

        $this->assertSame([
            ['tipo' => 'dependencia', 'rubro' => '16', 'nombre' => 'ADMINISTRACION CENTRAL', 'ingresos' => 600.0, 'gastos' => 600.0, 'profundidad' => 0],
            ['tipo' => 'grupo', 'rubro' => '', 'nombre' => 'Ingresos', 'ingresos' => 600.0, 'gastos' => null, 'profundidad' => 0],
            ['tipo' => 'agrupacion', 'rubro' => '1', 'nombre' => 'Ingresos', 'ingresos' => 600.0, 'gastos' => null, 'profundidad' => 0],
            ['tipo' => 'agrupacion', 'rubro' => '1.1', 'nombre' => 'Ingresos corrientes', 'ingresos' => 600.0, 'gastos' => null, 'profundidad' => 1],
            ['tipo' => 'rubro', 'rubro' => '1.1.01-1.2.1', 'nombre' => 'Predial  -1.2.1-ICLD', 'ingresos' => 600.0, 'gastos' => null, 'profundidad' => 2],
            ['tipo' => 'grupo', 'rubro' => '', 'nombre' => 'Gastos de funcionamiento y servicio de la deuda', 'ingresos' => null, 'gastos' => 500.0, 'profundidad' => 0],
            ['tipo' => 'agrupacion', 'rubro' => '2', 'nombre' => 'Gastos', 'ingresos' => null, 'gastos' => 500.0, 'profundidad' => 0],
            ['tipo' => 'agrupacion', 'rubro' => '2.1', 'nombre' => 'Funcionamiento', 'ingresos' => null, 'gastos' => 500.0, 'profundidad' => 1],
            ['tipo' => 'rubro', 'rubro' => '2.1.1-1.2.1', 'nombre' => 'Gastos de personal  -1.2.1-ICLD', 'ingresos' => null, 'gastos' => 500.0, 'profundidad' => 2],
            ['tipo' => 'grupo', 'rubro' => '', 'nombre' => 'Gastos de inversión', 'ingresos' => null, 'gastos' => 100.0, 'profundidad' => 0],
            ['tipo' => 'agrupacion', 'rubro' => '24', 'nombre' => 'Sector: TRANSPORTE', 'ingresos' => null, 'gastos' => 100.0, 'profundidad' => 0],
            ['tipo' => 'agrupacion', 'rubro' => '24.02', 'nombre' => 'Programa: INFRAESTRUCTURA VIAL', 'ingresos' => null, 'gastos' => 100.0, 'profundidad' => 1],
            ['tipo' => 'agrupacion', 'rubro' => '24.02.1500', 'nombre' => 'Subprograma: RED VIAL', 'ingresos' => null, 'gastos' => 100.0, 'profundidad' => 2],
            ['tipo' => 'agrupacion', 'rubro' => '24.02.1500.013', 'nombre' => 'Producto: VÍA MEJORADA', 'ingresos' => null, 'gastos' => 100.0, 'profundidad' => 3],
            ['tipo' => 'agrupacion', 'rubro' => '24.02.1500.013.00', 'nombre' => 'Indicador: KILÓMETROS MEJORADOS', 'ingresos' => null, 'gastos' => 100.0, 'profundidad' => 4],
        ], array_slice($filas, 0, 15), 'La mayor "1.2" (sin valor) y las de otra versión no salen; la inversión lleva el árbol de la ejecución por dependencia.');
        $this->assertSame('rubro', $filas[15]['tipo']);
        $this->assertSame(100.0, $filas[15]['gastos']);
        $this->assertStringStartsWith('24.02.1500.013.00-BPIN1', $filas[15]['rubro'], 'El código del árbol es el comienzo del código del rubro.');
        $this->assertSame(5, $filas[15]['profundidad'], 'El rubro de inversión va bajo sus cinco niveles.');
        $this->assertSame(['dependencia', '21', 400.0, 400.0], [$filas[16]['tipo'], $filas[16]['rubro'], $filas[16]['ingresos'], $filas[16]['gastos']]);
        $this->assertStringEndsWith('/ Sin situación de fondos', $filas[count($filas) - 1]['nombre'], 'La inversión SSF lo dice en el nombre, como en la modificación presupuestal.');
    }

    /**
     * Con el subprograma apagado en los parámetros del rubro de inversión,
     * el árbol no lleva ese nivel ni su tramo en los códigos.
     */
    public function test_el_arbol_de_inversion_sigue_el_parametro_del_subprograma(): void
    {
        $this->db->table('ccpet_parametros_rubro')->insert([
            ['tipo' => 'inversion', 'cuenta' => 0, 'fuente' => 1, 'dependencia' => 0, 'vigencia' => 0, 'medio_pago' => 0, 'indicador' => 1, 'bpin' => 1, 'meta' => 0, 'subprograma' => 0],
        ]);

        $filas = array_values(array_filter($this->query()->liquidacion('2026')->filas(), fn (array $fila): bool => $fila['tipo'] !== 'dependencia' && $fila['gastos'] === 400.0));

        $this->assertSame(
            [['agrupacion', '19'], ['agrupacion', '19.02'], ['agrupacion', '19.02.011'], ['agrupacion', '19.02.011.00'], ['rubro', '19.02.011.00-BPIN2-1.3.2']],
            array_map(fn (array $fila): array => [$fila['tipo'], $fila['rubro']], array_slice($filas, 1)),
        );
    }

    public function test_los_gastos_de_otra_base_de_la_red_van_bajo_su_base_y_los_ingresos_solo_son_de_la_propia(): void
    {
        $liquidacion = $this->query(conRed: true)->liquidacion('2026');

        $this->assertTrue($liquidacion->red);
        $this->assertSame(['Alcaldía', 'Concejo'], array_column($liquidacion->bases, 'nombre'));
        $this->assertSame(
            ['base' => 'Concejo', 'codigo' => '01', 'nombre' => 'CONCEJO', 'ingresos' => 0.0, 'funcionamiento' => 50.0, 'inversion' => 0.0, 'gastos' => 50.0],
            $liquidacion->dependencias()[2],
        );
        $this->assertSame(['tipo' => 'base', 'rubro' => '16', 'nombre' => 'Alcaldía', 'ingresos' => null, 'gastos' => null, 'profundidad' => 0], $liquidacion->filas()[0]);
        $this->assertSame(-50.0, $liquidacion->totales()['diferencia']);
    }

    public function test_una_base_que_no_abre_queda_en_sin_leer(): void
    {
        $liquidacion = (new LiquidacionPresupuestoQuery($this->db, [
            ...$this->secciones(),
            new SeccionRed('30', 'Concejo', fn (): Connection => throw new RuntimeException('sin acceso')),
        ]))->liquidacion('2026');

        $this->assertSame(['30 - Concejo'], $liquidacion->sinLeer);
        $this->assertSame(1000.0, $liquidacion->totales()['gastos']);
    }

    public function test_vigencia_sin_captura(): void
    {
        $liquidacion = $this->query()->liquidacion('2030');

        $this->assertTrue($liquidacion->vacia());
        $this->assertSame([], $liquidacion->filas());
        $this->assertSame(0.0, $liquidacion->totales()['ingresos']);
    }

    public function test_los_actos_son_los_de_presupuesto_inicial_no_anulados_de_la_vigencia_o_la_anterior(): void
    {
        $actos = $this->query()->actos('2026');

        $this->assertSame([14, 10], array_column($actos, 'id'), 'Del más reciente; sin el de modificación, el anulado ni el de 2024.');
        $this->assertSame(
            ['id' => 10, 'consecutivo' => 5, 'descripcion' => 'Acto 10', 'fecha' => '2025-12-10', 'vigencia' => '2025', 'valor' => 1000.0, 'estado' => 'S'],
            $actos[1],
        );
    }

    public function test_el_pdf_y_el_excel_se_arman(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $liquidacion = $this->query(conRed: true)->liquidacion('2026');

        $this->assertStringStartsWith('%PDF', (new LiquidacionPresupuestoPdf($issuer, $liquidacion, 'Sin finalizar'))->build()->render()->Output('', 'S'));
        $hoja = (new LiquidacionPresupuestoSpreadsheet($issuer, $liquidacion, 'Sin finalizar', '20/12/2026 10:00'))->build()->getActiveSheet();
        $this->assertSame('Liquidación', $hoja->getTitle());
        $columnaA = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $columnaA[] = (string) $hoja->getCell('A'.$fila->getRowIndex())->getValue();
        }
        $this->assertContains('16 - Alcaldía', $columnaA, 'La base es una banda con su código y nombre.');
        $this->assertContains('1.1.01-1.2.1', $columnaA);
        $this->assertContains('TOTAL', $columnaA);
        $fila = array_search('24.02.1500.013.00', $columnaA, true) + 1;
        $this->assertSame(4, $hoja->getStyle('B'.$fila)->getAlignment()->getIndent(), 'El nombre lleva la sangría de su nivel.');
        $this->assertSame("\u{00A0}\u{00A0}\u{00A0}\u{00A0}", LiquidacionPresupuestoPdf::sangria(2));
        $this->assertSame('', LiquidacionPresupuestoPdf::sangria(0));
        $this->assertSame('liquidacion_presupuesto_inicial_2026.xlsx', $liquidacion->nombreArchivo('xlsx'));
        $this->assertSame(LiquidacionPresupuesto::TITULO, 'Liquidación del presupuesto inicial');
    }
}
