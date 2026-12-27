<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaQuery;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\ValoresDependencia;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Lo que lee la ejecución por dependencia (ver EjecucionDependenciaDatabase).
 */
final class EjecucionDependenciaQueryTest extends TestCase
{
    use EjecucionDependenciaDatabase;

    protected function setUp(): void
    {
        $this->dependenciaDatabase();
    }

    /**
     * @param  list<SeccionRed>|null  $bases
     */
    private function query(?array $bases = null): EjecucionDependenciaQuery
    {
        return new EjecucionDependenciaQuery($this->db, $bases ?? [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)]);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function ejecucion(array $filtros = []): EjecucionDependencia
    {
        return $this->query()->ejecucion(FiltrosDependencia::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * Los rubros por dependencia y rubro completo, con sus columnas distintas de cero.
     *
     * @return array<string, array<string, float>>
     */
    private static function rubros(EjecucionDependencia $ejecucion): array
    {
        $rubros = [];
        foreach ($ejecucion->bases as $base) {
            foreach ($base->dependencias as $dependencia) {
                foreach ($dependencia->filas as $fila) {
                    if ($fila->esRubro()) {
                        $rubros[$dependencia->codigo.' '.$fila->rubro?->original()] = self::columnas($fila->valores);
                    }
                }
            }
        }
        ksort($rubros);

        return $rubros;
    }

    /**
     * @return array<string, float>
     */
    private static function columnas(ValoresDependencia $valores): array
    {
        $columnas = ['inicial' => $valores->inicial];
        foreach (ValoresDependencia::COLUMNAS as $columna) {
            $columnas[$columna] = $valores->periodo[$columna];
            $columnas[$columna.'_anterior'] = $valores->anterior[$columna];
        }

        return array_filter($columnas, fn (float $valor): bool => $valor != 0.0);
    }

    public function test_cada_rubro_suma_sus_columnas_en_su_dependencia_activa(): void
    {
        $this->assertSame([
            '16 2.1.1.01-1.2.1-16-1-CSF' => ['inicial' => 1500.0, 'adicion' => 140.0, 'credito' => 30.0, 'disponibilidad' => 800.0, 'disponibilidad_liberados' => 100.0, 'compromisos' => 600.0, 'obligacion' => 500.0, 'pagos' => 500.0],
            '16 2.1.1.02-1.2.1-16-1-CSF' => ['inicial' => 300.0, 'reduccion' => 20.0, 'contracredito' => 30.0, 'disponibilidad' => 200.0, 'compromisos' => 150.0, 'compromisos_liberados' => 10.0, 'obligacion' => 140.0, 'pagos' => 120.0],
            '16 459903100-B1-1.3.2-16-1-CSF' => ['adicion' => 400.0],
            '16 459903100-B1-1.3.2-16-1-SSF' => ['inicial' => 200.0],
            '16 459903100-B1-M1-1.2.1-16-1-CSF' => ['inicial' => 1000.0, 'disponibilidad' => 900.0, 'compromisos' => 700.0, 'obligacion' => 600.0, 'pagos' => 640.0],
            '21 2.2.1.01-1.2.1-21-1-CSF' => ['inicial' => 70.0],
        ], self::rubros($this->ejecucion()));
    }

    public function test_lo_que_va_del_primero_de_enero_a_la_fecha_inicial_es_el_periodo_anterior(): void
    {
        $rubros = self::rubros($this->ejecucion(['fecha_inicial' => '2025-02-01', 'dependencias' => ['16'], 'tipos' => ['2.1']]));

        $this->assertEquals(['inicial' => 1500.0, 'adicion' => 100.0, 'credito' => 30.0, 'disponibilidad' => 800.0, 'disponibilidad_liberados' => 100.0, 'compromisos' => 600.0, 'obligacion' => 500.0, 'pagos' => 500.0, 'adicion_anterior' => 40.0], $rubros['16 2.1.1.01-1.2.1-16-1-CSF']);
    }

    public function test_el_rubro_sigue_la_parametrizacion_y_su_nombre_lleva_la_fuente(): void
    {
        $filas = array_values(array_filter($this->ejecucion()->bases[0]->dependencias[0]->filas, fn ($fila): bool => $fila->esRubro()));

        $this->assertSame([
            ['2.1.1.01-1.2.1-16-1-CSF', 'Sueldo básico  -1.2.1-ICLD'],
            ['2.1.1.02-1.2.1-16-1-CSF', 'Primas  -1.2.1-ICLD'],
            ['45.99.1000.031.00-B1-1.3.2-16-1-CSF', 'Archivo central  -1.3.2-SGP'],
            ['45.99.1000.031.00-B1-1.3.2-16-1-SSF', 'Archivo central  -1.3.2-SGP / Sin situación de fondos'],
            ['45.99.1000.031.00-B1-1.2.1-16-1-CSF', 'Archivo central  -1.2.1-ICLD'],
        ], array_map(fn ($fila): array => [$fila->codigo, $fila->nombre], $filas));
    }

    public function test_con_metas_solo_el_rubro_con_meta_la_lleva_en_el_codigo_y_el_nombre(): void
    {
        $this->db->table('configbasica')->update(['meta' => 1]);
        $this->db->statement('ALTER TABLE plan_banco_proyectos ADD dependencia VARCHAR(5) NULL, ADD pdt_id INT NULL');
        foreach ([
            'CREATE TABLE plan_inscripcion_proyectos (banco_proyecto_id INT)',
            'CREATE TABLE plan_indicativo_cab (id INT, pdt_id INT)',
            'CREATE TABLE plan_indicativo_det_metas (plan_id INT, indicador VARCHAR(20), codigo VARCHAR(20), nombre VARCHAR(200))',
            'CREATE TABLE plan_banco_proyectos_det (banco_proyecto_id INT, fuente VARCHAR(30), medio_pago VARCHAR(3), meta VARCHAR(20))',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('plan_banco_proyectos')->insert(['id' => 7, 'bpin' => 'B1', 'objeto' => 'Archivo central', 'dependencia' => '16', 'pdt_id' => 1]);
        $this->db->table('plan_inscripcion_proyectos')->insert(['banco_proyecto_id' => 7]);
        $this->db->table('plan_indicativo_cab')->insert(['id' => 3, 'pdt_id' => 1]);
        $this->db->table('plan_indicativo_det_metas')->insert(['plan_id' => 3, 'indicador' => '459903100', 'codigo' => 'M1', 'nombre' => 'Organizar el archivo']);
        $this->db->table('plan_banco_proyectos_det')->insert([
            ['banco_proyecto_id' => 7, 'fuente' => '1.2.1', 'medio_pago' => 'CSF', 'meta' => 'M1'],
            ['banco_proyecto_id' => 7, 'fuente' => '1.3.2', 'medio_pago' => 'CSF', 'meta' => 'M1'],
        ]);

        $filas = array_values(array_filter($this->ejecucion()->bases[0]->dependencias[0]->filas, fn ($fila): bool => $fila->esRubro() && $fila->clase === 'inversion'));

        $this->assertSame([
            ['45.99.1000.031.00-B1-1.3.2-16-1-CSF', 'Archivo central  -1.3.2-SGP'],
            ['45.99.1000.031.00-B1-1.3.2-16-1-SSF', 'Archivo central  -1.3.2-SGP / Sin situación de fondos'],
            ['45.99.1000.031.00-B1-M1-1.2.1-16-1-CSF', 'Archivo central -  Meta: Organizar el archivo -1.2.1-ICLD'],
        ], array_map(fn ($fila): array => [$fila->codigo, $fila->nombre], $filas));
    }

    public function test_sin_subprograma_en_la_parametrizacion_el_arbol_y_el_rubro_no_lo_llevan(): void
    {
        $this->db->table('ccpet_parametros_rubro')->where('tipo', 'inversion')->update(['subprograma' => 0, 'dependencia' => 0, 'vigencia' => 0]);
        $this->db->table('ccpet_parametros_rubro')->where('tipo', 'funcionamiento')->update(['medio_pago' => 0]);
        $filas = $this->query()->ejecucion(FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']))->bases[0]->dependencias[0]->filas;
        $codigos = array_map(fn ($fila): string => $fila->codigo, $filas);

        $this->assertContains('2.1.1.01-1.2.1-16-1', $codigos);
        $this->assertSame(['45', '45.99', '45.99.031', '45.99.031.00', '45.99.031.00-B1-1.3.2-CSF'], array_slice(array_values(array_filter($codigos, fn (string $codigo): bool => str_starts_with($codigo, '45'))), 0, 5));
        $this->assertSame(['Sector: GOBIERNO TERRITORIAL', 'Programa: FORTALECIMIENTO', 'Producto: SERVICIO DE ARCHIVO', 'Indicador: ARCHIVOS ORGANIZADOS'], array_slice(array_values(array_map(fn ($fila): string => $fila->nombre, array_filter($filas, fn ($fila): bool => $fila->clase === 'inversion' && ! $fila->esRubro()))), 0, 4));
    }

    public function test_los_mayores_y_los_totales_suman_los_rubros(): void
    {
        $ejecucion = $this->ejecucion();
        $dependencia = $ejecucion->bases[0]->dependencias[0];
        $mayores = [];
        foreach ($dependencia->filas as $fila) {
            if (! $fila->esRubro()) {
                $mayores[$fila->codigo] = $fila->valores->definitivo();
            }
        }

        $this->assertSame(['2' => 1920.0, '2.1' => 1920.0, '2.1.1' => 1920.0, '45' => 1600.0, '45.99' => 1600.0, '45.99.1000' => 1600.0, '45.99.1000.031' => 1600.0, '45.99.1000.031.00' => 1600.0], $mayores);
        $this->assertSame(1920.0, $dependencia->totales()['funcionamiento']->definitivo());
        $this->assertSame(1600.0, $dependencia->totales()['inversion']->definitivo());
        $this->assertSame(3590.0, $ejecucion->totales()['gastos']->definitivo());
        $this->assertSame([['codigo' => '45', 'nombre' => 'GOBIERNO TERRITORIAL', 'definitivo' => 1600.0, 'compromisos' => 700.0, 'obligacion' => 600.0, 'pagos' => 640.0]], $ejecucion->sectores());
    }

    public function test_solo_salen_las_dependencias_activas_elegidas(): void
    {
        $ejecucion = $this->ejecucion(['dependencias' => ['21', '9']]);

        $this->assertSame(['21'], array_map(fn ($dependencia): string => $dependencia->codigo, $ejecucion->bases[0]->dependencias));
        $this->assertSame(['21 2.2.1.01-1.2.1-21-1-CSF'], array_keys(self::rubros($ejecucion)));
    }

    public function test_los_tipos_eligen_funcionamiento_o_inversion_como_la_legacy(): void
    {
        $this->assertSame(['16 2.1.1.01-1.2.1-16-1-CSF', '16 2.1.1.02-1.2.1-16-1-CSF'], array_keys(self::rubros($this->ejecucion(['tipos' => ['2.1']]))));
        $this->assertSame(
            ['16 459903100-B1-1.3.2-16-1-CSF', '16 459903100-B1-1.3.2-16-1-SSF', '16 459903100-B1-M1-1.2.1-16-1-CSF'],
            array_keys(self::rubros($this->ejecucion(['tipos' => ['2.3']]))),
        );
        $this->assertCount(4, self::rubros($this->ejecucion(['tipos' => ['2.2', '2.3']])));
    }

    public function test_los_filtros_de_inversion_y_el_medio_de_pago(): void
    {
        $this->assertSame(['16 459903100-B1-M1-1.2.1-16-1-CSF'], array_keys(self::rubros($this->ejecucion(['tipos' => ['2.3'], 'metas' => ['M1']]))));
        $this->assertSame([], self::rubros($this->ejecucion(['tipos' => ['2.3'], 'sectores' => ['12']])));
        $this->assertSame(['16 459903100-B1-1.3.2-16-1-SSF'], array_keys(self::rubros($this->ejecucion(['medio_pago' => 'SSF']))));
    }

    public function test_el_clasificador_deja_sus_rubros_tipo_c(): void
    {
        $this->assertSame(['16 2.1.1.01-1.2.1-16-1-CSF', '16 459903100-B1-1.3.2-16-1-SSF'], array_keys(self::rubros($this->ejecucion(['clasificadores' => ['4']]))));
    }

    /**
     * La legacy comparaba el comienzo del rubro con el inicial o con el final, no lo que quedaba entre ellos.
     */
    public function test_el_rango_deja_los_rubros_que_empiezan_por_el_inicial_o_el_final(): void
    {
        $this->assertSame(
            ['16 2.1.1.02-1.2.1-16-1-CSF', '21 2.2.1.01-1.2.1-21-1-CSF'],
            array_keys(self::rubros($this->ejecucion(['cuenta_inicial' => '2.1.1.02', 'cuenta_final' => '2.2']))),
        );
        $this->assertCount(3, self::rubros($this->ejecucion(['cuenta_inicial' => '45.99', 'cuenta_final' => '2.2', 'tipos' => ['2.3']])));
    }

    public function test_un_rubro_sin_suma_positiva_no_sale(): void
    {
        $this->db->table('ccpetcdp')->insert(['consvigencia' => 9, 'vigencia' => '2025', 'fecha' => '2025-08-01', 'tipo_mov' => '401']);
        $this->db->table('ccpetcdp_detalle')->insert(['consvigencia' => 9, 'vigencia' => '2025', 'cuenta' => '2.1.1.03', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16',
            'codigo_vigenciag' => '1', 'medio_pago' => 'CSF', 'valor' => 50, 'tipo_mov' => '401']);

        $this->assertArrayNotHasKey('16 2.1.1.03-1.2.1-16-1-CSF', self::rubros($this->ejecucion()));
    }

    /**
     * El inicial de un proyecto inactivo, o de una fila inactiva, no cuenta.
     */
    public function test_el_inicial_de_inversion_solo_cuenta_proyectos_y_filas_activas(): void
    {
        $this->db->table('ccpproyectospresupuesto')->insert(['id' => 2, 'idunidadej' => '16', 'codigo' => 'B1', 'vigencia' => 2025, 'nombre' => 'Archivo central', 'estado' => 'N']);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
            ['codproyecto' => 2, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'indicador_producto' => '459903100', 'vigencia_gasto' => '1', 'metas' => 'M1', 'valorcsf' => 999, 'valorssf' => 0, 'estado' => 'S'],
            ['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'indicador_producto' => '459903100', 'vigencia_gasto' => '1', 'metas' => 'M1', 'valorcsf' => 888, 'valorssf' => 0, 'estado' => 'N'],
            ['codproyecto' => 1, 'id_fuente' => '1.3.2', 'medio_pago' => 'SSF', 'indicador_producto' => '459903100', 'vigencia_gasto' => '1', 'metas' => '', 'valorcsf' => 0, 'valorssf' => 777, 'estado' => 'N'],
        ]);

        $rubros = self::rubros($this->ejecucion());

        $this->assertSame(1000.0, $rubros['16 459903100-B1-M1-1.2.1-16-1-CSF']['inicial']);
        $this->assertSame(200.0, $rubros['16 459903100-B1-1.3.2-16-1-SSF']['inicial']);
    }

    public function test_una_base_que_no_abre_queda_sin_leer(): void
    {
        $ejecucion = $this->query([
            new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db),
            new SeccionRed('20', 'Hospital', fn (): Connection => throw new RuntimeException('sin base')),
        ])->ejecucion(FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));

        $this->assertSame(['20 - Hospital'], $ejecucion->sinLeer);
        $this->assertSame(['16'], array_map(fn ($base): string => $base->codigo, $ejecucion->bases));
    }

    public function test_las_bases_elegidas(): void
    {
        $ejecucion = $this->query([
            new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db),
            new SeccionRed('20', 'Hospital', fn (): Connection => throw new RuntimeException('sin base')),
        ])->ejecucion(FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'secciones' => ['16']]));

        $this->assertSame([], $ejecucion->sinLeer);
    }

    public function test_las_opciones_de_los_filtros(): void
    {
        $opciones = $this->query()->opciones();

        $this->assertSame([['codigo' => '16', 'nombre' => 'Alcaldía', 'dependencias' => [['codigo' => '16', 'nombre' => 'ADMINISTRACION CENTRAL'], ['codigo' => '21', 'nombre' => 'FONDO LOCAL DE SALUD']]]], $opciones['bases']);
        $this->assertSame(['2.1', '2.2', '2.3'], array_column($opciones['tipos'], 'codigo'));
        $this->assertSame([['codigo' => '4', 'nombre' => 'Nómina']], $opciones['clasificadores']);
        $this->assertSame([], $opciones['sectores']);
    }

    public function test_los_rubros_del_rango_de_inversion_van_con_puntos(): void
    {
        $this->assertSame(
            [['codigo' => '45', 'nombre' => 'GOBIERNO TERRITORIAL', 'tipo' => 'A'], ['codigo' => '45.99', 'nombre' => 'FORTALECIMIENTO', 'tipo' => 'A'], ['codigo' => '45.99.031', 'nombre' => 'SERVICIO DE ARCHIVO', 'tipo' => 'A'], ['codigo' => '45.99.031.00', 'nombre' => 'ARCHIVOS ORGANIZADOS', 'tipo' => 'C']],
            $this->query()->rubrosRango(true),
        );
    }

    public function test_un_pago_parcial_suma_solo_lo_que_pago(): void
    {
        $this->pagoParcial($this->db, 1, 1, 0.4);

        $this->assertSame(200.0, self::rubros($this->ejecucion())['16 2.1.1.01-1.2.1-16-1-CSF']['pagos']);
    }
}
