<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use Modules\Presupuesto\PresupuestoInicial\FiltroInversionInicial;
use Modules\Presupuesto\PresupuestoInicial\ReporteInversionInicial;
use PHPUnit\Framework\TestCase;

/**
 * Las lecturas de Inicial de inversión, como InversionInicialModel.
 */
final class InversionInicialQueryTest extends TestCase
{
    use InversionInicialDatabase;

    protected function setUp(): void
    {
        $this->inversionDatabase();
    }

    public function test_los_datos_iniciales_traen_los_planes_activos_y_las_listas(): void
    {
        $datos = $this->query()->datosIniciales();

        $this->assertSame([['codigo' => '1', 'nombre' => 'Plan 2024-2027']], $datos['pdts']);
        $this->assertSame(['2026'], $datos['vigencias']);
        $this->assertSame(['16', '18'], array_column($datos['secciones'], 'codigo'));
        $this->assertSame(['16', '21'], array_column($datos['dependencias'], 'codigo'));
        $this->assertSame(['1000', '8111'], array_column($datos['politicas_publicas'], 'codigo'));
        $this->assertFalse($datos['usa_meta']);
    }

    public function test_los_rubros_salen_del_plan_y_de_los_proyectos_inscritos_del_programa(): void
    {
        $rubros = $this->query()->rubros(new FiltroInversionInicial(1, '2026'));

        $this->assertSame(
            ['B5|459903100||1.3.2', 'B2|459903100||1.2.1', 'B1|190500100||1.2.1', 'B1|190500200||1.3.2'],
            array_column($rubros, 'clave'),
            'En orden de línea, sector y programa; los proyectos en el orden de su inscripción; sin el inactivo ni el no inscrito.',
        );
        $this->assertSame([400.0, 360.0, 150.0, 70.0], array_column($rubros, 'valor_planeacion'), 'Sin metas, la planeación se suma por fuente.');
        $this->assertSame('45.99.1000.031.00-B2-1.2.1', $rubros[1]['rubro']);
        $this->assertSame(['Personas vacunadas', 'Servicio de vacunación'], [$rubros[3]['nombre_indicador'], $rubros[3]['nombre_producto']], 'El indicador de una meta también cuenta.');
        $this->assertSame(['Archivos organizados', 'Servicio de archivo', 'ICLD'], [$rubros[1]['nombre_indicador'], $rubros[1]['nombre_producto'], $rubros[1]['nombre_fuente']], 'El primer nombre.');
    }

    public function test_un_plan_en_dos_lineas_da_cada_rubro_una_vez_con_sus_lineas(): void
    {
        $rubros = $this->query()->rubros(new FiltroInversionInicial(1, '2026'));

        $this->assertSame(['Línea uno', 'Línea dos'], $rubros[1]['lineas']);
        $this->assertSame(['Línea dos'], $rubros[2]['lineas']);
    }

    public function test_el_presupuesto_suma_las_dos_situaciones_sin_meta_y_de_proyectos_activos(): void
    {
        $rubros = $this->query()->rubros(new FiltroInversionInicial(1, '2026'));

        $this->assertSame([null, 280.0, null, null], array_column($rubros, 'valor_presupuesto'));
        $this->assertSame([250.0, 30.0, '1'], [$rubros[1]['valor_csf'], $rubros[1]['valor_ssf'], $rubros[1]['vigencia_gasto']]);
    }

    public function test_el_presupuesto_no_cuenta_las_filas_inactivas(): void
    {
        $fila = (array) $this->db->table('ccpproyectospresupuesto_presupuesto')->where('codproyecto', 1)->where('medio_pago', 'CSF')->where('metas', '0')->first();
        unset($fila['id']);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert(['valorcsf' => 600, 'estado' => 'N'] + $fila);
        $query = $this->query();

        $this->assertSame(280.0, $query->rubros(new FiltroInversionInicial(1, '2026'))[1]['valor_presupuesto']);
        $this->assertSame(250.0, $query->presupuesto('2026', 'B2', '459903100', '', '1.2.1', 'CSF', '1')['valor'] ?? null);
    }

    /**
     * Las dos situaciones de 1.2.1 de B2 (dependencia 16) por el indicador
     * o su producto; lo de otra fuente, situación, vigencia, BPIN o
     * dependencia, lo anulado y lo que no es 201 no cuenta.
     */
    public function test_la_ejecucion_de_un_rubro_lista_cada_documento_con_su_cantidad(): void
    {
        $rubro = ['vigencia' => '2026', 'seccion_presupuestal' => '16', 'bpim' => 'B2', 'fuente' => '1.2.1', 'medio_pago' => 'CSF'];
        $this->db->table('ccpet_adiciones')->insert([
            $rubro + ['programatico' => '459903100'],
            $rubro + ['programatico' => '4599031'],
            ['programatico' => '459903100', 'medio_pago' => 'SSF'] + $rubro,
            ['programatico' => '459903100', 'fuente' => '1.3.2'] + $rubro,
            ['programatico' => '459903100', 'vigencia' => '2025'] + $rubro,
        ]);
        $this->db->table('ccpet_adiciones')->insert(['programatico' => '459903100', 'tipo_cuenta' => 'I'] + $rubro);
        $this->db->table('ccpet_traslados')->insert(['programatico' => '459903100', 'seccion_presupuestal' => '21'] + $rubro);
        $this->db->table('ccpetcdp')->insert([['consvigencia' => 1, 'vigencia' => '2026', 'tipo_mov' => '201'], ['consvigencia' => 2, 'vigencia' => '2026', 'tipo_mov' => '401']]);
        $this->db->table('ccpetcdp_detalle')->insert([
            ['consvigencia' => 1, 'tipo_mov' => '201', 'indicador_producto' => '459903100'] + $rubro,
            ['consvigencia' => 2, 'tipo_mov' => '401', 'indicador_producto' => '459903100'] + $rubro,
        ]);
        $this->db->table('tesoordenpago')->insert([['id_orden' => 1, 'estado' => 'N'], ['id_orden' => 2, 'estado' => 'S']]);
        $this->db->table('tesoordenpago_det')->insert([
            ['id_orden' => 1, 'indicador_producto' => '459903100'] + $rubro,
            ['id_orden' => 2, 'indicador_producto' => '459903100', 'bpim' => 'B5'] + $rubro,
        ]);
        $this->db->table('tesoegresosnomina')->insert([['id_egreso' => 1, 'fecha' => '2026-03-01', 'estado' => 'S']]);
        $this->db->table('tesoegresosnomina_det')->insert(['id_egreso' => 1, 'seccion_presupuestal' => '16', 'bpin' => 'B2', 'fuente' => '1.2.1', 'indicador_producto' => '459903100', 'medio_pago' => 'CSF']);
        $query = $this->query();

        $this->assertSame(
            ['Adiciones (2)', 'Disponibilidades / CDP (1)', 'Egresos de nómina (1)'],
            $query->ejecucion('2026', '16', 'B2', '459903100', '4599031', '', '1.2.1', 'CSF', '1'),
        );
        $this->assertSame(['Adiciones (1)'], $query->ejecucion('2026', '16', 'B2', '459903100', '4599031', '', '1.2.1', 'SSF', '1'));
        $this->assertSame([], $query->ejecucion('2026', '16', 'B1', '190500100', '1905001', '', '1.2.1', 'CSF', '1'));
    }

    public function test_los_rubros_se_filtran_por_seccion_y_dependencia(): void
    {
        $this->assertSame(['B1', 'B1'], array_column($this->query()->rubros(new FiltroInversionInicial(1, '2026', '16', '21')), 'bpin'));
        $this->assertSame([], $this->query()->rubros(new FiltroInversionInicial(1, '2026', '18')));
        $this->assertSame([], $this->query()->rubros(new FiltroInversionInicial(2, '2027')));
        $this->assertSame([9.0], array_column($this->query()->rubros(new FiltroInversionInicial(1, '2025')), 'valor_planeacion'));
    }

    public function test_con_metas_cada_rubro_es_de_una_meta(): void
    {
        $this->db->table('configbasica')->update(['meta' => 1]);

        $rubros = $this->query()->rubros(new FiltroInversionInicial(1, '2026'));

        $this->assertSame(['B2|459903100|M1|1.2.1'], array_column($rubros, 'clave'));
        $this->assertSame([60.0, 77.0], [$rubros[0]['valor_planeacion'], $rubros[0]['valor_presupuesto']]);
        $this->assertSame(['45.99.1000.031.00-B2-M1-1.2.1', 'Meta archivo'], [$rubros[0]['rubro'], $rubros[0]['nombre_meta']]);
    }

    public function test_el_presupuesto_de_una_situacion_trae_su_valor_y_atributos(): void
    {
        $query = $this->query();

        $this->assertSame(
            ['valor' => 250.0, 'vigencia_gasto' => '1', 'politica_publica' => '1000', 'detalle_sectorial' => '0', 'sectorial_gasto' => '0'],
            $query->presupuesto('2026', 'B2', '459903100', '', '1.2.1', 'CSF', '1'),
        );
        $this->assertSame(30.0, $query->presupuesto('2026', 'B2', '459903100', '', '1.2.1', 'SSF', '1')['valor'] ?? null);
        $this->assertNull($query->presupuesto('2026', 'B1', '190500100', '', '1.2.1', 'CSF', '1'));
    }

    /** Lo viejo sin vigencia del gasto es de la vigencia actual. */
    public function test_cada_vigencia_del_gasto_tiene_su_presupuesto(): void
    {
        $fila = (array) $this->db->table('ccpproyectospresupuesto_presupuesto')->where('id', 1)->first();
        unset($fila['id']);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([['valorcsf' => 40, 'vigencia_gasto' => '4'] + $fila, ['valorcsf' => 8, 'vigencia_gasto' => ''] + $fila]);
        $rubro = ['2026', 'B2', '459903100', '', '1.2.1', 'CSF'];

        $this->assertSame([['codigo' => '1', 'valor' => 258.0], ['codigo' => '4', 'valor' => 40.0]], $this->query()->vigenciasGuardadas(...$rubro));
        $this->assertSame([258.0, '1'], array_slice(array_values($this->query()->presupuesto(...[...$rubro, '1']) ?? []), 0, 2));
        $this->assertSame([40.0, '4'], array_slice(array_values($this->query()->presupuesto(...[...$rubro, '4']) ?? []), 0, 2));
        $this->assertNull($this->query()->presupuesto(...[...$rubro, '2']));
        $this->assertSame([], $this->query()->vigenciasGuardadas('2026', 'B1', '190500100', '', '1.2.1', 'CSF'));
    }

    public function test_la_ejecucion_se_mira_en_su_vigencia_del_gasto(): void
    {
        $rubro = ['vigencia' => '2026', 'seccion_presupuestal' => '16', 'bpim' => 'B2', 'fuente' => '1.2.1', 'medio_pago' => 'CSF', 'programatico' => '459903100'];
        $this->db->table('ccpet_adiciones')->insert([['codigo_vigenciag' => '4'] + $rubro, ['codigo_vigenciag' => ''] + $rubro, ['codigo_vigenciag' => ''] + $rubro]);
        $ejecucion = fn (string $vigenciaGasto): array => $this->query()->ejecucion('2026', '16', 'B2', '459903100', '4599031', '', '1.2.1', 'CSF', $vigenciaGasto);

        $this->assertSame([['Adiciones (2)'], ['Adiciones (1)'], []], [$ejecucion('1'), $ejecucion('4'), $ejecucion('2')]);
    }

    public function test_las_listas_sectoriales_dependen_del_sector(): void
    {
        $query = $this->query();

        $salud = $query->listasSectoriales('19');
        $this->assertSame(['0', '19.01.17'], array_column($salud['detalles_sectorial'], 'codigo'));
        $this->assertSame(['0', '2', '10'], array_column($salud['sectoriales_gasto'], 'codigo'));
        $this->assertSame(['0', '22.01.01'], array_column($query->listasSectoriales('22')['detalles_sectorial'], 'codigo'));
        $otro = $query->listasSectoriales('45');
        $this->assertSame([['0'], ['0']], [array_column($otro['detalles_sectorial'], 'codigo'), array_column($otro['sectoriales_gasto'], 'codigo')]);
    }

    public function test_el_reporte_lleva_el_arbol_y_cada_situacion_como_rubro(): void
    {
        $reporte = $this->query()->reporte(new FiltroInversionInicial(1, '2026'));

        $this->assertSame([
            ['unidad', 'Sección 16', 1361.0],
            ['dependencia', 'Dependencia 16', 1361.0],
            ['nivel', '45', 1361.0],
            ['nivel', '45.99', 1361.0],
            ['nivel', '1000', 1361.0],
            ['nivel', '45.99.031', 1361.0],
            ['nivel', '45.99.031', 5.0],
            ['rubro', '45.99.1000.031.-B2-1.2.1-16-1-CSF', 5.0],
            ['nivel', '45.99.031.00', 1356.0],
            ['rubro', '45.99.1000.031.00-B2-1.2.1-16-1-CSF', 1326.0],
            ['rubro', '45.99.1000.031.00-B2-1.2.1-16-1-SSF', 30.0],
        ], array_map(fn (array $f): array => [$f['tipo'], $f['rubro'], $f['valor']], $reporte->filas()));
        $this->assertSame('Proyecto gobierno  -1.2.1-ICLD viejo / Sin situación de fondos', $reporte->filas()[10]['nombre']);
        $this->assertSame('Sector: Gobierno', $reporte->filas()[2]['nombre']);
        $this->assertSame(['Plan 2024-2027', 'Todas', ['1 - VIGENCIA ACTUAL'], 1361.0], [$reporte->pdt, $reporte->seccion, $reporte->vigenciasGasto, $reporte->total()]);
    }

    /** Un id igual al código de otra dependencia le ponía el nombre equivocado. */
    public function test_el_reporte_nombra_la_dependencia_por_codigo_antes_que_por_id(): void
    {
        $query = $this->query();
        $this->db->table('pptoseccion_presupuestal')->delete();
        $this->db->table('pptoseccion_presupuestal')->insert([
            ['id' => 16, 'id_seccion_presupuestal' => '21', 'nombre' => 'Fondo de salud', 'estado' => 'S', 'vigencia' => 2026],
            ['id' => 17, 'id_seccion_presupuestal' => '16', 'nombre' => 'Administración central', 'estado' => 'S', 'vigencia' => 2026],
        ]);

        $fila = $query->reporte(new FiltroInversionInicial(1, '2026'))->filas()[1];

        $this->assertStringContainsString('Administración central', $fila['nombre']);
    }

    public function test_el_reporte_de_una_seccion_sin_valores_sale_vacio(): void
    {
        $reporte = $this->query()->reporte(new FiltroInversionInicial(1, '2026', '18'));

        $this->assertTrue($reporte->vacio());
        $this->assertSame('18 - Concejo', $reporte->seccion);
        $this->assertSame(ReporteInversionInicial::TIPOS, '2.3 - Inversión');
    }

    /** Partir de la planeación omitía lo que no la tiene y repetía el BPIN de dos dependencias. */
    public function test_el_reporte_sale_del_presupuesto_guardado_y_no_de_la_planeacion(): void
    {
        $query = $this->query();
        $proyecto = fn (int $id, string $dependencia, string $bpin): array => [
            'id' => $id, 'idunidadej' => $dependencia, 'codigo' => $bpin, 'vigencia' => 2027, 'nombre' => $bpin, 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'N', 'estado' => 'S',
        ];
        $this->db->table('ccpproyectospresupuesto')->insert([$proyecto(10, '16', 'B2'), $proyecto(11, '21', 'B2'), $proyecto(12, '99', 'SIN-PLAN')]);
        $plantilla = (array) $this->db->table('ccpproyectospresupuesto_presupuesto')->where('id', 1)->first();
        unset($plantilla['id']);
        foreach ([[10, 100, '1'], [10, 7, '2'], [11, 200, '1'], [12, 400, '1']] as [$id, $valor, $vigenciaGasto]) {
            $this->db->table('ccpproyectospresupuesto_presupuesto')->insert(['codproyecto' => $id, 'valorcsf' => $valor, 'vigencia_gasto' => $vigenciaGasto] + $plantilla);
        }
        $totales = fn (FiltroInversionInicial $filtro): array => array_merge(...array_map(
            fn (array $s): array => array_map(fn (array $d): array => [$s['codigo'], $d['codigo'], $d['nombre'], $d['total']], $s['dependencias']),
            $query->reporte($filtro)->secciones,
        ));

        $this->assertSame([
            ['16', '16', 'Administración central', 107.0], ['16', '21', 'Fondo de salud', 200.0], ['', '99', 'DEPENDENCIA SIN CONFIGURAR', 400.0],
        ], $totales(new FiltroInversionInicial(1, '2027')));
        $this->assertSame(['1 - VIGENCIA ACTUAL', '2 - RESERVAS'], $query->reporte(new FiltroInversionInicial(1, '2027'))->vigenciasGasto);
        $this->assertSame(307.0, $query->reporte(new FiltroInversionInicial(1, '2027', '16'))->total());
        $this->assertSame(200.0, $query->reporte(new FiltroInversionInicial(1, '2027', '16', '21'))->total());
    }

    public function test_el_reporte_separa_las_metas_si_la_entidad_las_maneja(): void
    {
        $query = $this->query();
        $this->db->table('configbasica')->update(['meta' => 1]);

        $reporte = $query->reporte(new FiltroInversionInicial(1, '2026'));

        $this->assertSame(1361.0, $reporte->total());
        $rubros = array_filter($reporte->filas(), fn (array $f): bool => $f['tipo'] === 'rubro');
        $this->assertEqualsCanonicalizing([5.0, 30.0, 250.0, 77.0, 999.0], array_column($rubros, 'valor'));
    }
}
