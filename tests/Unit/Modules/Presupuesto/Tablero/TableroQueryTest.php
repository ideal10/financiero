<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Tablero;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\Tablero\AlertasTablero;
use Modules\Presupuesto\Tablero\DocumentoPendiente;
use Modules\Presupuesto\Tablero\FiltrosTablero;
use Modules\Presupuesto\Tablero\Tablero;
use Modules\Presupuesto\Tablero\TableroQuery;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\Modules\Presupuesto\EjecucionGastos\EjecucionGastosDatabase;

/**
 * El tablero con los gastos de EjecucionGastosDatabase (vigencia 2025: ICLD,
 * 1.2.1, y SGP, 1.3.2), un segundo proyecto sin compromisos (B2, 250 de SGP) y
 * estos ingresos de ICLD: inicial 2.000; recaudos de 700 en febrero, 60 en
 * mayo con la fuente `1.2.1_01`, y 300 en marzo y 90 en diciembre de 2024.
 */
final class TableroQueryTest extends TestCase
{
    use EjecucionGastosDatabase;

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
        $det = "ADD COLUMN productoservicio VARCHAR(20) DEFAULT '', ADD COLUMN meta VARCHAR(20) DEFAULT ''";
        foreach ([
            "ALTER TABLE ccpet_adiciones ADD COLUMN estado VARCHAR(1) DEFAULT 'S', ADD COLUMN clasificador VARCHAR(20) DEFAULT ''",
            "ALTER TABLE ccpet_reducciones ADD COLUMN estado VARCHAR(1) DEFAULT 'S', ADD COLUMN tipo_cuenta VARCHAR(1) DEFAULT 'G'",
            'CREATE TABLE ccpetinicialing (cuenta VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45), vigencia_gasto VARCHAR(5), medio_pago VARCHAR(5), valor DOUBLE, vigencia VARCHAR(4))',
            'CREATE TABLE tesoreciboscaja (id_recibos INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE pptorecibocajappto (idrecibo INT, cuenta VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45), medio_pago VARCHAR(5), vigencia_gasto VARCHAR(5), productoservicio VARCHAR(20), valor DOUBLE, vigencia VARCHAR(4), tipo VARCHAR(1))',
            // Lo que además leen los reportes de compromisos y de disponibilidades.
            'CREATE TABLE configbasica (meta INT NOT NULL)',
            "ALTER TABLE cuentasccpet ADD COLUMN dependencia VARCHAR(5) DEFAULT ''",
            'CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20))',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(50), objeto VARCHAR(300))',
            "CREATE TABLE cuentasingresosccpet (id INT AUTO_INCREMENT PRIMARY KEY, version INT DEFAULT 1, codigo VARCHAR(50), codigo_auxiliar VARCHAR(20) DEFAULT '', nombre VARCHAR(200), nombre_auxiliar VARCHAR(200) DEFAULT '', dependencia VARCHAR(5) DEFAULT '', tipo VARCHAR(1))",
            'CREATE TABLE terceros (cedulanit VARCHAR(20), razonsocial VARCHAR(200), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), persona INT NOT NULL DEFAULT 2)',
            "ALTER TABLE ccpetcdp ADD COLUMN estado VARCHAR(1) DEFAULT 'S', ADD COLUMN solicita VARCHAR(50) DEFAULT 'Secretaría', ADD COLUMN objeto VARCHAR(200) DEFAULT 'Objeto'",
            "ALTER TABLE ccpetrp ADD COLUMN idcdp INT DEFAULT 0, ADD COLUMN tercero VARCHAR(30) DEFAULT '123', ADD COLUMN detalle VARCHAR(200) DEFAULT 'Objeto', ADD COLUMN contrato VARCHAR(10) DEFAULT ''",
            "ALTER TABLE ccpetcdp_detalle RENAME COLUMN id TO id_cdpdetalle, {$det}",
            "ALTER TABLE ccpetrp_detalle RENAME COLUMN id TO id_cdpdetalle, {$det}",
            "ALTER TABLE tesoordenpago ADD COLUMN vigencia VARCHAR(4) DEFAULT '2025', ADD COLUMN id_rp INT DEFAULT 0, ADD COLUMN tipo_mov VARCHAR(3) DEFAULT '201'",
            "ALTER TABLE tesoordenpago_det {$det}",
            "ALTER TABLE tesoegresos ADD COLUMN tipo_mov VARCHAR(3) DEFAULT '201', ADD COLUMN concepto VARCHAR(100) DEFAULT ''",
            'ALTER TABLE humnomina_aprobado ADD COLUMN id_nom INT DEFAULT 7, ADD COLUMN id_aprob INT DEFAULT 0, ADD COLUMN id_solicitud INT DEFAULT 0',
            "ALTER TABLE tesoegresosnomina ADD COLUMN version INT DEFAULT 0, ADD COLUMN concepto VARCHAR(100) DEFAULT ''",
            "ALTER TABLE tesoegresosnomina_det ADD COLUMN id_orden INT DEFAULT 7, ADD COLUMN estado VARCHAR(1) DEFAULT 'S', {$det}",
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('cuentasingresosccpet')->insert(['codigo' => '1.1.01', 'nombre' => 'Ingresos tributarios', 'tipo' => 'A']);
        $this->db->table('configbasica')->insert(['meta' => 0]);
        $this->db->table('terceros')->insert(['cedulanit' => '123', 'razonsocial' => 'ACME', 'nombre1' => '', 'nombre2' => '', 'apellido1' => '', 'apellido2' => '']);
        $this->db->table('tesoordenpago')->where('id_orden', 1)->update(['id_rp' => 1]);
        $this->db->table('tesoordenpago')->where('id_orden', 3)->update(['id_rp' => 2]);
        $this->db->table('ccpproyectospresupuesto')->insert(['id' => 2, 'idunidadej' => '16', 'codigo' => 'B2', 'vigencia' => 2025, 'nombre' => 'Parque']);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert(['codproyecto' => 2, 'id_fuente' => '1.3.2', 'medio_pago' => 'CSF', 'indicador_producto' => '459903100', 'vigencia_gasto' => '1', 'valorcsf' => 250, 'valorssf' => 0]);

        $comun = ['cuenta' => '1.1.01', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1'];
        $this->db->table('ccpet_adiciones')->where('tipo_cuenta', 'I')->delete();
        $this->db->table('ccpetinicialing')->insert($comun + ['fuente' => '1.2.1', 'valor' => 2000, 'vigencia' => '2025']);
        foreach ([1 => ['2025-02-10', '1.2.1', 700], ['2025-05-10', '1.2.1_01', 60], ['2024-03-10', '1.2.1', 300], ['2024-12-10', '1.2.1', 90]] as $recibo => [$fecha, $fuente, $valor]) {
            $this->db->table('tesoreciboscaja')->insert(['id_recibos' => $recibo, 'fecha' => $fecha, 'estado' => 'S']);
            $this->db->table('pptorecibocajappto')->insert($comun + ['idrecibo' => $recibo, 'fuente' => $fuente, 'productoservicio' => '', 'valor' => $valor, 'vigencia' => substr($fecha, 0, 4), 'tipo' => '']);
        }
    }

    /**
     * @param  list<SeccionRed>|null  $bases
     */
    private function query(?array $bases = null): TableroQuery
    {
        return new TableroQuery($this->db, $bases ?? [$this->propia()]);
    }

    private function propia(): SeccionRed
    {
        return new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function tablero(array $filtros = []): Tablero
    {
        return $this->query()->tablero(FiltrosTablero::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-11-30']));
    }

    public function test_los_totales_son_los_de_la_ejecucion_de_gastos(): void
    {
        $esperado = array_fill_keys(['cdp', 'rp', 'cxp', 'egreso'], 0.0);
        foreach ((new EjecucionGastosQuery($this->db, []))->movimientos($this->db, new FiltrosEjecucion('2025-01-01', '2025-11-30')) as $movimiento) {
            if (isset($esperado[$movimiento->columna])) {
                $esperado[$movimiento->columna] += $movimiento->valor;
            }
        }
        $totales = $this->tablero()->totalesGastos();

        $this->assertSame($esperado, array_intersect_key($totales, $esperado));
        // 1.800 de funcionamiento, 1.200 de B1 y 250 de B2, más 500 de adiciones, menos 20, más 90 y menos 40 de traslados.
        $this->assertSame(3780.0, $totales['definitivo']);
    }

    /** En inversión la suma de los meses no da el total: por eso cada mes se lee desde el comienzo. */
    public function test_lo_acumulado_termina_en_los_totales(): void
    {
        $tablero = $this->tablero();
        $ultimo = $tablero->mensual[10];

        $this->assertCount(11, $tablero->mensual);
        $this->assertSame(['mes' => 'Enero', 'recaudo' => 0.0, 'disponibilidades' => 0.0, 'compromisos' => 0.0, 'obligado' => 0.0, 'pagos' => 0.0], $tablero->mensual[0]);
        $this->assertSame(700.0, $tablero->mensual[1]['recaudo']);
        $gastos = $tablero->totalesGastos();
        $this->assertSame(['mes' => 'Noviembre', 'recaudo' => 760.0, 'disponibilidades' => $gastos['cdp'], 'compromisos' => $gastos['rp'], 'obligado' => $gastos['cxp'], 'pagos' => $gastos['egreso']], $ultimo);
    }

    public function test_las_fuentes_juntan_sus_sufijos_con_ingresos_y_gastos(): void
    {
        $fuentes = array_column($this->tablero()->porFuente(), null, 'codigo');

        $this->assertSame(['1.2.1', '1.3.2'], array_map(strval(...), array_keys($fuentes)));
        $this->assertSame(['meta' => 2000.0, 'recaudo' => 760.0], array_intersect_key($fuentes['1.2.1'], ['meta' => 0, 'recaudo' => 0]));
        $this->assertSame(['ICLD', ['1.2.1']], [$fuentes['1.2.1']['nombre'], $fuentes['1.2.1']['codigos']]);
        $this->assertSame([0.0, 850.0, 0.0], [$fuentes['1.3.2']['meta'], $fuentes['1.3.2']['definitivo'], $fuentes['1.3.2']['compromisos']]);
    }

    public function test_el_avance_por_sector_dependencia_y_proyecto_suma_lo_mismo(): void
    {
        $tablero = $this->tablero();
        $sectores = $tablero->porSector();
        $proyectos = array_column($tablero->porProyecto(), null, 'codigo');

        $this->assertEqualsCanonicalizing([['2.1', 'Funcionamiento', false], ['45', 'GOBIERNO TERRITORIAL', true]], array_map(fn (array $fila): array => [$fila['codigo'], $fila['nombre'], $fila['sector']], $sectores));
        foreach (['definitivo' => 'definitivo', 'compromisos' => 'rp', 'obligado' => 'cxp', 'pagos' => 'egreso'] as $campo => $columna) {
            $this->assertSame($tablero->totalesGastos()[$columna], array_sum(array_column($sectores, $campo)), $campo);
            $this->assertSame($tablero->totalesGastos()[$columna], array_sum(array_column($tablero->porDependencia(), $campo)), $campo);
        }
        $this->assertSame(['Archivo central', 1650.0], [$proyectos['B1']['nombre'], $proyectos['B1']['definitivo']]);
        $this->assertSame(['Parque', 250.0, 0.0], [$proyectos['B2']['nombre'], $proyectos['B2']['definitivo'], $proyectos['B2']['compromisos']]);
        $this->assertSame(['Sin BPIN registrado', 40.0], [$proyectos['']['nombre'], $proyectos['']['pagos']]);
    }

    public function test_los_documentos_con_saldo_del_mas_viejo_al_mas_nuevo(): void
    {
        $tablero = $this->tablero();
        $ver = fn (DocumentoPendiente $documento): string => "{$documento->numero} {$documento->dias} {$documento->tercero} {$documento->saldo()}";

        // El RP 1 tiene 100 sin obligar; el 2, otros 100; el 5 es de una nómina anulada.
        $this->assertSame(['1 274 ACME 100', '2 273 ACME 100', '5 270 ACME 99'], array_map($ver, $tablero->rps));
        // Los RP de la prueba no dicen de qué CDP son: todo el disponible queda por comprometer.
        $this->assertSame(['1 302 Secretaría 700', '2 301 Secretaría 850', '4 298 Secretaría 200'], array_map($ver, $tablero->cdps));
    }

    public function test_las_tablas_suman_lo_mismo_que_las_graficas(): void
    {
        $tablero = $this->tablero();
        $tablas = $tablero->toArray()['tablas'];
        $gastos = $tablero->totalesGastos();
        $suma = static fn (string $tabla, string $campo): float => round(array_sum(array_column($tablas[$tabla], $campo)), 2);

        foreach (['disponibilidades' => 'cdp', 'compromisos' => 'rp', 'obligado' => 'cxp', 'pagos' => 'egreso'] as $campo => $columna) {
            $this->assertSame($gastos[$columna], $suma('meses', $campo), $campo);
            $this->assertSame($gastos[$columna], $suma('vigencias', $campo), $campo);
        }
        $this->assertSame($gastos['saldo'], $suma('rubros', 'saldo'));
        $this->assertSame(round(760 - $gastos['rp'], 2), $suma('cierre', 'resultado'));
        // Del 1 de enero al 30 de noviembre de 2024 entraron 300: los 90 de diciembre no cuentan.
        $this->assertSame([['codigo' => '1.1.01', 'nombre' => 'Ingresos tributarios', 'presupuesto' => 2000.0, 'recaudo' => 760.0, 'anterior' => 300.0]], $tablas['ingresos']);
        $this->assertSame(['ACME'], array_column($tablas['terceros'], 'nombre'));
        foreach ($tablas['por_pagar'] as $documento) {
            $this->assertSame(round($documento['valor'] - $documento['ejecutado'], 2), $documento['saldo']);
        }
        $this->assertSame([], $this->tablero(['fuentes' => ['1.3.2']])->toArray()['tablas']['terceros']);
    }

    public function test_los_filtros_valen_para_todo(): void
    {
        $sgp = $this->tablero(['fuentes' => ['1.3.2']]);
        $this->assertSame([850.0, 0.0, [], []], [$sgp->totalesGastos()['definitivo'], $sgp->totalesIngresos()['recaudo'], $sgp->rps, $sgp->cdps]);

        $otra = $this->tablero(['dependencias' => ['9']]);
        $this->assertSame([0.0, 0.0, [], []], [$otra->totalesGastos()['definitivo'], $otra->totalesIngresos()['recaudo'], $otra->rps, (new AlertasTablero($otra))->lista()]);
        $this->assertSame([], $this->tablero(['vigencias_gasto' => ['2']])->porFuente());
    }

    public function test_las_alertas_con_su_valor(): void
    {
        $tablero = $this->tablero();
        $fuentes = array_column($tablero->porFuente(), null, 'codigo');
        $alertas = array_column((new AlertasTablero($tablero))->lista(), null, 'clave');

        $this->assertSame(['fuentes_sin_caja', 'rp_viejos', 'fuentes_sin_respaldo', 'proyectos_quietos', 'cdp_viejos', 'descuadres'], array_values(array_diff(array_keys($alertas), ['pagos_sin_rp'])));
        $this->assertSame([1, round($fuentes['1.2.1']['pagos'] - 760, 2), ['1.2.1']], [$alertas['fuentes_sin_caja']['cantidad'], $alertas['fuentes_sin_caja']['valor'], $alertas['fuentes_sin_caja']['fuentes']]);
        $this->assertSame([3, 299.0], [$alertas['rp_viejos']['cantidad'], $alertas['rp_viejos']['valor']]);
        $this->assertSame([1, 250.0], [$alertas['proyectos_quietos']['cantidad'], $alertas['proyectos_quietos']['valor']]);
        $this->assertSame([2, 930.0 + 850.0], [$alertas['descuadres']['cantidad'], $alertas['descuadres']['valor']]);
    }

    public function test_el_historico_compara_los_mismos_dias_y_deja_el_recaudo_hasta_diciembre(): void
    {
        [$a2024, $a2025] = $this->query()->historico(FiltrosTablero::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-06-30']));

        $this->assertSame([2024, 2025], [$a2024['anio'], $a2025['anio']]);
        $this->assertSame([0.0, 0.0, 300.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 90.0], $a2024['recaudos']);
        $this->assertSame([0.0, 700.0, 0.0, 0.0, 60.0, 0.0, null, null, null, null, null, null], $a2025['recaudos']);
        $this->assertSame(['funcionamiento' => 849.0, 'deuda' => 0.0, 'inversion' => 740.0, 'comercial' => 0.0], $a2025['compromisos']);
    }

    public function test_suma_la_red_y_avisa_la_base_que_no_abre(): void
    {
        $otra = clone $this->db;
        $filtros = FiltrosTablero::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-11-30']);
        $tablero = $this->query([
            $this->propia(),
            new SeccionRed('17', 'Hospital', fn (): Connection => $otra),
            new SeccionRed('18', 'Cerrada', fn (): Connection => throw new RuntimeException('no abre')),
        ])->tablero($filtros);

        $this->assertSame(2 * 3780.0, $tablero->totalesGastos()['definitivo']);
        $this->assertSame(['', 'Hospital'], array_values(array_unique(array_column($tablero->toArray()['rps']['documentos'], 'entidad'))));
        $this->assertSame(['18 - Cerrada'], $tablero->sinLeer);
    }

    public function test_las_opciones_de_los_filtros(): void
    {
        $opciones = $this->query()->opciones();

        $this->assertSame([['codigo' => '16', 'nombre' => 'ADMINISTRACION CENTRAL'], ['codigo' => '9', 'nombre' => 'CONCEJO']], $opciones['dependencias']);
        $this->assertSame(['1.2.1', '1.3.2'], array_column($opciones['fuentes'], 'codigo'));
        $this->assertSame(['1', '2'], array_column($opciones['vigencias_gasto'], 'codigo'));
    }
}
