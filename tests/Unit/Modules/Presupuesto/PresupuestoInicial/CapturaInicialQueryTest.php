<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use Modules\Presupuesto\PresupuestoInicial\FiltroCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\ReportePresupuestoInicial;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use PHPUnit\Framework\TestCase;

/**
 * Las lecturas de Inicial de ingresos y de gastos, como IngresosInicialModel
 * y GastosInicialModel.
 */
final class CapturaInicialQueryTest extends TestCase
{
    use CapturaInicialDatabase;

    private static function filtro(string $dependencia = '16', string $medioPago = 'CSF', string $vigencia = '2026'): FiltroCapturaInicial
    {
        return new FiltroCapturaInicial($dependencia, $vigencia, '1', $medioPago);
    }

    /**
     * @return array<string, float>
     */
    private function valores(FiltroCapturaInicial $filtro): array
    {
        return array_column($this->query()->cuentas($filtro), 'valor', 'codigo');
    }

    public function test_las_cuentas_son_las_seleccionadas_y_sus_agrupaciones_de_la_ultima_version_en_orden_de_codigo(): void
    {
        $this->capturaDatabase();

        $cuentas = $this->query()->cuentas(self::filtro());

        $this->assertSame(
            ['1', '1.1', '1.1.01', '1.1.01.01', '1.1.01.02-01', '1.1.02', '1.1.02.01-83111'],
            array_column($cuentas, 'codigo'),
            '1.2 no tiene seleccionadas debajo y 1.9 es de una versión vieja.',
        );
        $this->assertSame(['codigo' => '1.1.01.02-01', 'nombre' => 'Industria - Avisos', 'tipo' => 'C', 'nivel' => 4, 'valor' => 200.0], $cuentas[4]);
        $this->assertSame(['1', '1.1', '1.1.01', '1.1.01.01'], array_column($this->query()->cuentas(self::filtro('21')), 'codigo'));
    }

    public function test_el_valor_suma_lo_que_empieza_por_el_codigo_sin_producto_y_el_cpc_va_por_su_producto(): void
    {
        $this->capturaDatabase();

        $this->assertSame([
            '1' => 1740.0,
            '1.1' => 1740.0,
            '1.1.01' => 1740.0,
            '1.1.01.01' => 1500.0,
            '1.1.01.02-01' => 200.0,
            '1.1.02' => 0.0,
            '1.1.02.01-83111' => 300.0,
        ], $this->valores(self::filtro()), 'Las agrupaciones suman 1.1.01.09 (no seleccionada) y dejan fuera lo guardado por CPC.');
        $this->assertSame(70.0, $this->valores(self::filtro('16', 'SSF'))['1.1.01.01']);
        $this->assertSame(900.0, $this->valores(self::filtro('21'))['1.1.01.01']);
    }

    public function test_el_total_del_filtro_incluye_lo_guardado_por_cpc(): void
    {
        $this->capturaDatabase();

        $this->assertSame(2040.0, $this->query()->total(self::filtro()));
        $this->assertSame(0.0, $this->query()->total(self::filtro('16', 'CSF', '2027')));
    }

    public function test_cada_fuente_con_el_valor_de_la_cuenta(): void
    {
        $this->capturaDatabase();

        $this->assertSame([
            ['codigo' => '1.2.1', 'nombre' => 'ICLD', 'valor' => 1000.0],
            ['codigo' => '1.3.2', 'nombre' => 'SGP', 'valor' => 500.0],
        ], $this->query()->fuentes(self::filtro(), '1.1.01.01'));
        $this->assertSame([300.0, 0.0], array_column($this->query()->fuentes(self::filtro(), '1.1.02.01-83111'), 'valor'), 'Por CPC: la cuenta base y el producto.');
        $this->assertSame([200.0, 0.0], array_column($this->query()->fuentes(self::filtro(), '1.1.01.02-01'), 'valor'), 'Por consecutivo: el código completo.');
    }

    public function test_como_se_guarda_cada_cuenta(): void
    {
        $this->capturaDatabase();

        $this->assertSame(['1.1.01.01', ''], $this->query()->rubro('1.1.01.01'));
        $this->assertSame(['1.1.01.02-01', ''], $this->query()->rubro('1.1.01.02-01'));
        $this->assertSame(['1.1.02.01', '83111'], $this->query()->rubro('1.1.02.01-83111'));
        $this->assertSame(['1.1.02.01-99', ''], $this->query()->rubro('1.1.02.01-99'), 'Un auxiliar que no está en el catálogo va completo.');
    }

    public function test_los_atributos_guardados_o_los_de_por_defecto_con_el_tercero(): void
    {
        $this->capturaDatabase();
        $this->db->table('ccpet_destinoespecifico')->insert([
            'cuenta' => '1.1.01.01', 'fuente' => '1.2.1', 'seccion' => '16', 'destinacion_especifica' => 'S', 'tiponorma' => '2',
            'numeronorma' => '015', 'fechanorma' => '2025-11-30', 'detalle_sectorial' => '10', 'politica_publica' => '8111', 'id_entidad' => 7,
        ]);

        $guardados = $this->query()->atributos('16', '1.1.01.01', '1.2.1');
        $porDefecto = $this->query()->atributos('21', '1.1.01.01', '1.2.1');

        $this->assertTrue($guardados['guardados']);
        $this->assertSame(['destinacion_especifica' => 'S', 'tipo_norma' => '2', 'numero_norma' => '015', 'fecha_norma' => '2025-11-30', 'detalle_sectorial' => '10', 'politica_publica' => '8111', 'id_entidad' => 7], $guardados['atributos']->toArray());
        $this->assertSame(['nit' => '899999', 'nombre' => 'Ministerio de Salud'], $guardados['tercero']);
        $this->assertFalse($porDefecto['guardados']);
        $this->assertSame(['destinacion_especifica' => 'N', 'tipo_norma' => '', 'numero_norma' => '', 'fecha_norma' => '', 'detalle_sectorial' => '0', 'politica_publica' => '1', 'id_entidad' => 0], $porDefecto['atributos']->toArray());
        $this->assertNull($porDefecto['tercero']);
    }

    public function test_la_fecha_de_norma_vacia_de_la_legacy_se_lee_vacia(): void
    {
        $this->capturaDatabase();
        $this->db->table('ccpet_destinoespecifico')->insert([
            'cuenta' => '1.1.01.01', 'fuente' => '1.2.1', 'seccion' => '16', 'destinacion_especifica' => 'N', 'tiponorma' => '',
            'numeronorma' => '', 'fechanorma' => '0000-00-00', 'detalle_sectorial' => '0', 'politica_publica' => '1', 'id_entidad' => 0,
        ]);

        $this->assertSame('', $this->query()->atributos('16', '1.1.01.01', '1.2.1')['atributos']->fechaNorma);
    }

    public function test_los_terceros_oficiales_por_nit_o_nombre_paginados(): void
    {
        $this->capturaDatabase();

        $this->assertSame(
            ['terceros' => [['id_entidad' => 7, 'nit' => '899999', 'nombre' => 'Ministerio de Salud']], 'pagina' => 1, 'paginas' => 1, 'total' => 1],
            $this->query()->terceros('salud', 1, 20),
        );
        $this->assertSame([8], array_column($this->query()->terceros('', 2, 1)['terceros'], 'id_entidad'));
        $this->assertSame(0, $this->query()->terceros('100%', 1, 20)['total'], 'El % se busca como texto.');
    }

    public function test_las_listas_de_la_pantalla(): void
    {
        $this->capturaDatabase();

        $datos = [...$this->query()->datosIniciales(), ...$this->query()->listasAtributos()];

        $this->assertSame([['codigo' => '21', 'nombre' => 'Fondo local de salud'], ['codigo' => '16', 'nombre' => 'Administración central']], $datos['dependencias']);
        $this->assertSame(['2026', '2027'], $datos['vigencias']);
        $this->assertSame(['0', '2', '10'], array_column($datos['detalles_sectorial'], 'codigo'), 'Activos y en orden numérico.');
        $this->assertSame(['0', '2'], array_column($datos['tipos_norma'], 'codigo'));
        $this->assertSame(['1000', '8111'], array_column($datos['politicas_publicas'], 'codigo'));
        $this->assertSame(['1', '2'], array_column($datos['vigencias_gasto'], 'codigo'));
    }

    public function test_el_reporte_lleva_todo_lo_capturado_por_unidad_y_dependencia(): void
    {
        $this->capturaDatabase();

        $reporte = $this->query()->reporte('2026');

        $this->assertSame('1 - VIGENCIA ACTUAL', $reporte->vigenciasGastoMostradas());
        $this->assertCount(1, $reporte->secciones);
        $this->assertSame(['16', 'Unidad central', 3010.0], [$reporte->secciones[0]['codigo'], $reporte->secciones[0]['nombre'], $reporte->secciones[0]['total']]);
        [$central, $salud] = $reporte->secciones[0]['dependencias'];
        $this->assertSame(['16', 2110.0], [$central['codigo'], $central['total']], 'Con 1.1.01.09 (no seleccionada) y lo guardado por CPC.');
        $this->assertSame([
            ['A', '1', 2110.0],
            ['A', '1.1', 2110.0],
            ['A', '1.1.01', 1810.0],
            ['C', '1.1.01.01-1.2.1-16-1-CSF', 1000.0],
            ['C', '1.1.01.01-1.2.1-16-1-SSF', 70.0],
            ['C', '1.1.01.01-1.3.2-16-1-CSF', 500.0],
            ['C', '1.1.01.02-01-1.2.1-16-1-CSF', 200.0],
            ['C', '1.1.01.09-1.2.1-16-1-CSF', 40.0],
            ['A', '1.1.02', 300.0],
            ['C', '1.1.02.01-1.2.1-16-1-CSF', 300.0],
        ], array_map(fn (array $c): array => [$c['tipo'], $c['rubro'], $c['valor']], $central['cuentas']));
        $this->assertSame('Predial  -1.2.1-ICLD / Sin situación de fondos', $central['cuentas'][4]['nombre']);
        $this->assertSame('Industria-Avisos  -1.2.1-ICLD', $central['cuentas'][6]['nombre']);
        $this->assertSame(['21', 900.0], [$salud['codigo'], $salud['total']]);
        $this->assertSame(3010.0, $reporte->total());
        $this->assertSame((float) $this->db->table('ccpetinicialing')->where('vigencia', '2026')->sum('valor'), $reporte->total());
    }

    public function test_gastos_lee_su_catalogo_sus_seleccionadas_y_su_tabla(): void
    {
        $this->capturaDatabase();
        $gastos = $this->query(CatalogoPresupuestal::Gastos);
        $filtro = self::filtro();

        $this->assertSame(
            ['2.1' => 800.0, '2.1.1' => 800.0, '2.1.1.01' => 800.0, '2.2' => 100.0, '2.2.1' => 100.0],
            array_column($gastos->cuentas($filtro), 'valor', 'codigo'),
            '2.3 no tiene seleccionadas debajo.',
        );
        $this->assertSame(900.0, $gastos->total($filtro));
        $this->assertSame([800.0, 0.0], array_column($gastos->fuentes($filtro, '2.1.1.01'), 'valor'));
        $this->assertSame(['codigo' => '2.2.1', 'nombre' => 'Intereses'], $gastos->cuentaCaptura('16', '2.2.1'));
        $this->assertNull($gastos->cuentaCaptura('16', '1.1.01.01'), 'Las cuentas de ingresos no son de gastos.');
    }

    public function test_el_reporte_de_gastos_usa_los_parametros_de_funcionamiento_y_lista_los_tipos(): void
    {
        $this->capturaDatabase();
        $this->db->table('ccpet_parametros_rubro')->where('tipo', 'funcionamiento')->update(['dependencia' => 0, 'vigencia' => 0]);

        $reporte = $this->query(CatalogoPresupuestal::Gastos)->reporte('2026');

        $this->assertSame([
            ['A', '2.1', 800.0], ['A', '2.1.1', 800.0], ['C', '2.1.1.01-1.2.1-CSF', 800.0], ['A', '2.2', 100.0], ['C', '2.2.1-1.2.1-CSF', 100.0],
        ], array_map(fn (array $c): array => [$c['tipo'], $c['rubro'], $c['valor']], $reporte->secciones[0]['dependencias'][0]['cuentas']));
        $this->assertSame('Sueldos  -1.2.1-ICLD', $reporte->secciones[0]['dependencias'][0]['cuentas'][2]['nombre']);
        $this->assertSame('2.1 - Funcionamiento, 2.2 - Servicio de la deuda', $reporte->tipos());
        $this->assertSame('Captura inicial del presupuesto de gastos', $reporte->titulo());
        $this->assertSame('presupuesto_inicial_gastos.pdf', $reporte->nombreArchivo('pdf'));
        $this->assertSame('Ingresos', $this->query()->reporte('2026')->tipos());
    }

    /** La exportación de 2027 salía vacía: las dependencias seguían configuradas en 2026. */
    public function test_el_reporte_trae_las_dependencias_sin_configurar_en_la_vigencia(): void
    {
        $this->capturaDatabase();
        $valor = fn (string $dependencia, float $valor, string $vigenciaGasto = '1'): array => [
            'cuenta' => '1.1.01.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => $dependencia, 'vigencia_gasto' => $vigenciaGasto, 'medio_pago' => 'CSF',
            'vigencia' => '2027', 'producto_servicio' => '', 'valor' => $valor, 'finalizar' => 'N',
        ];
        $this->db->table('ccpetinicialing')->insert([$valor('16', 10), $valor('16', 3, '2'), $valor('17', 20), $valor('99', 40), $valor('21', 0)]);

        $reporte = $this->query()->reporte('2027');

        $this->assertSame([['16', 'Unidad central', 33.0], ['', ReportePresupuestoInicial::SIN_CONFIGURAR, 40.0]], array_map(
            fn (array $s): array => [$s['codigo'], $s['nombre'], $s['total']],
            $reporte->secciones,
        ));
        $this->assertSame([['16', 'Administración central', 13.0], ['17', 'Inactiva', 20.0]], array_map(
            fn (array $d): array => [$d['codigo'], $d['nombre'], $d['total']],
            $reporte->secciones[0]['dependencias'],
        ));
        $this->assertSame('1 - VIGENCIA ACTUAL, 2 - RESERVAS', $reporte->vigenciasGastoMostradas());
        $this->assertSame(5.0, $this->query()->reporte('2025')->total());
        $this->assertTrue($this->query()->reporte('2024')->vacio());
    }

    public function test_el_reporte_nombra_la_dependencia_con_la_fila_de_su_vigencia(): void
    {
        $this->capturaDatabase();
        $this->db->table('pptoseccion_presupuestal')->insert(['id_seccion_presupuestal' => '16', 'nombre' => 'Nombre de 2027', 'estado' => 'S', 'vigencia' => 2027, 'id_unidad_ejecutora' => '16']);

        $this->assertSame('Administración central', $this->query()->reporte('2026')->secciones[0]['dependencias'][0]['nombre']);
        $this->assertCount(2, $this->query()->reporte('2026')->secciones[0]['dependencias'], 'Un código en dos vigencias no se repite.');
    }
}
