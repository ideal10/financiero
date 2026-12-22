<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresosDependencia;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionIngresosDependencia\EjecucionIngresosDependencia;
use Modules\Presupuesto\EjecucionIngresosDependencia\EjecucionIngresosDependenciaQuery;
use Modules\Presupuesto\EjecucionIngresosDependencia\FilaDependencia;
use Modules\Presupuesto\EjecucionIngresosDependencia\GraficasIngresos;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosDatabase;

/**
 * Lo que lee la ejecución de ingresos por dependencia (ver
 * EjecucionIngresosDatabase). Aquí se agregan lo que la general no lee: una
 * retención de industria y comercio de 60 (y 8 anulada y 9 de tipo R) y una
 * reversión de rubro de 12, las dos en el predial ICLD CSF vigencia 1. La
 * dependencia 9 tiene un recibo de 7.
 */
final class EjecucionIngresosDependenciaQueryTest extends TestCase
{
    use EjecucionIngresosDatabase;

    private const string PREDIAL = '1.1.01.01-1.2.1-16-1-CSF';

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
        $db = $this->db;
        foreach ([
            'ALTER TABLE ccpet_clasificadoringresos_cab ADD estado VARCHAR(1) NOT NULL DEFAULT \'1\'',
            'CREATE TABLE tesoindustriaretenciones_cab (id INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE tesoindustriaretencione_ppto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, idrecibo INT, cuenta VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                medio_pago VARCHAR(3), vigencia_gasto VARCHAR(5), valor DOUBLE, vigencia VARCHAR(4), tipo VARCHAR(10), productoservicio VARCHAR(30))',
            'CREATE TABLE ccpet_reversion_rubros (id_rubro INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE ccpet_reversion_rubros_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_rubro INT, codigo VARCHAR(45), fuente VARCHAR(45), dependencia VARCHAR(45),
                vigencia_codigo VARCHAR(5), medio_pago VARCHAR(3), valor DOUBLE)',
            'CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT)',
            "INSERT INTO ccpet_parametros_rubro VALUES ('ingreso', 1, 1, 1, 1, 1), ('funcionamiento', 1, 0, 0, 0, 0)",
        ] as $sql) {
            $db->statement($sql);
        }
        $db->table('tesoindustriaretenciones_cab')->insert([['id' => 1, 'fecha' => '2025-06-10', 'estado' => 'S'], ['id' => 2, 'fecha' => '2025-06-10', 'estado' => 'N']]);
        $linea = ['cuenta' => '1.1.01.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'vigencia' => '2025', 'productoservicio' => ''];
        $db->table('tesoindustriaretencione_ppto')->insert([
            ['idrecibo' => 1, 'valor' => 60, 'tipo' => ''] + $linea,
            ['idrecibo' => 2, 'valor' => 8, 'tipo' => ''] + $linea,
            ['idrecibo' => 1, 'valor' => 9, 'tipo' => 'R'] + $linea,
        ]);
        $db->table('ccpet_reversion_rubros')->insert([['id_rubro' => 1, 'fecha' => '2025-07-01', 'estado' => 'S']]);
        $db->table('ccpet_reversion_rubros_det')->insert([['id_rubro' => 1, 'codigo' => '1.1.01.01', 'fuente' => '1.2.1', 'dependencia' => '16', 'vigencia_codigo' => '1', 'medio_pago' => 'CSF', 'valor' => 12]]);
        $db->table('pptorecibocajappto')->insert([['idrecibo' => 1, 'valor' => 7, 'tipo' => '', 'seccion_presupuestal' => '9'] + $linea]);
    }

    private function query(): EjecucionIngresosDependenciaQuery
    {
        return new EjecucionIngresosDependenciaQuery($this->db, [
            new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db),
            new SeccionRed('20', 'Hospital', fn (): Connection => throw new RuntimeException('sin base')),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private static function filtros(array $filtros = []): FiltrosDependencia
    {
        return FiltrosDependencia::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']);
    }

    /**
     * Las filas de una dependencia: código => fila.
     *
     * @return array<string, FilaDependencia>
     */
    private static function filas(EjecucionIngresosDependencia $ejecucion, string $dependencia = '16'): array
    {
        foreach ($ejecucion->bases[0]->dependencias as $candidata) {
            if ($candidata->codigo === $dependencia) {
                return array_column(array_map(static fn (FilaDependencia $fila): array => [$fila->codigo, $fila], $candidata->filas), 1, 0);
            }
        }

        return [];
    }

    public function test_un_rubro_suma_todos_sus_recaudos_y_los_que_solo_lee_esta_pantalla(): void
    {
        $filas = self::filas($this->query()->ejecucion(self::filtros()));

        // 470 de la general, más 60 de industria y comercio, menos 12 de la reversión.
        $this->assertEquals(['inicial' => 1200, 'adicion' => 300, 'reduccion' => 100, 'definitivo' => 1400, 'recaudo' => 518, 'saldo' => 882, 'porcentaje' => 37], $filas[self::PREDIAL]->valores->pantalla());
    }

    public function test_un_rubro_no_se_parte_por_cpc_ni_por_clasificador(): void
    {
        $filas = self::filas($this->query()->ejecucion(self::filtros()));

        $this->assertSame(210.0, $filas['1.1.02.05.001-1.2.1-16-1-CSF']->valores->periodo->recaudo);
        $this->assertSame(650.0, $filas['1.2.10.02-1.3.2-16-1-CSF']->valores->periodo->recaudo);
    }

    /**
     * El rubro usa la fila de ingresos de la configuración. Dos rubros que
     * con ella se escriben igual siguen siendo dos filas.
     */
    public function test_el_rubro_se_escribe_segun_la_configuracion_de_ingresos(): void
    {
        $this->db->table('ccpet_parametros_rubro')->where('tipo', 'ingreso')->update(['vigencia' => 0, 'medio_pago' => 0]);
        $dependencia = array_column($this->query()->ejecucion(self::filtros())->bases[0]->dependencias, null, 'codigo')['16'];
        $codigos = array_values(array_map(static fn (FilaDependencia $fila): string => $fila->codigo, array_filter($dependencia->filas, static fn (FilaDependencia $fila): bool => $fila->cuenta === '1.1.01.01')));

        $this->assertSame(['1.1.01.01-1.2.1-16', '1.1.01.01-1.2.1-16', '1.1.01.01-1.3.2-16'], $codigos);
    }

    public function test_las_reservas_suman_como_recaudo(): void
    {
        $filas = self::filas($this->query()->ejecucion(self::filtros(['vigencias_gasto' => ['2']])));

        $this->assertSame(35.0, $filas['1.1.01.01-1.2.1-16-2-CSF']->valores->periodo->recaudo);
        $this->assertArrayNotHasKey(self::PREDIAL, $filas);
    }

    public function test_un_rubro_con_solo_una_reduccion_sale_en_amarillo(): void
    {
        $ejecucion = $this->query()->ejecucion(self::filtros());

        $this->assertTrue(self::filas($ejecucion)['1.1.01.01-1.3.2-16-1-SSF']->valores->alerta());
        $this->assertSame(1, $ejecucion->alertas());
    }

    public function test_los_mayores_van_antes_de_sus_rubros_y_suman_lo_de_la_dependencia(): void
    {
        $ejecucion = $this->query()->ejecucion(self::filtros());
        $filas = self::filas($ejecucion);

        $this->assertSame([
            '1', '1.1', '1.1.01', self::PREDIAL, '1.1.01.01-1.2.1-16-2-CSF', '1.1.01.01-1.3.2-16-1-SSF',
            '1.1.02', '1.1.02.05', '1.1.02.05.001-1.2.1-16-1-CSF', '1.1.02.05.001-1.3.2-16-1-CSF', '1.2', '1.2.10', '1.2.10.02-1.3.2-16-1-CSF',
        ], array_map(strval(...), array_keys($filas)));
        $total = $ejecucion->bases[0]->dependencias[array_search('16', array_column($ejecucion->bases[0]->dependencias, 'codigo'), true)]->total();
        $this->assertEquals($filas['1']->valores->pantalla(), $total->pantalla());
        $this->assertSame(0, $filas['1']->profundidad());
        $this->assertSame('Predial -1.2.1-ICLD', $filas[self::PREDIAL]->nombre);
        $this->assertSame('Predial -1.3.2-SGP / Sin situación de fondos', $filas['1.1.01.01-1.3.2-16-1-SSF']->nombre);
    }

    public function test_cada_dependencia_activa_va_aparte_y_el_total_las_suma(): void
    {
        $ejecucion = $this->query()->ejecucion(self::filtros());

        $this->assertEqualsCanonicalizing(['16', '9'], array_column($ejecucion->bases[0]->dependencias, 'codigo'));
        $this->assertSame(7.0, self::filas($ejecucion, '9')['1.1.01.01-1.2.1-9-1-CSF']->valores->periodo->recaudo);
        // 518 + 35 + 210 + 5 + 650 de la 16 y 7 de la 9.
        $this->assertSame(1425.0, $ejecucion->total()->periodo->recaudo);
        $this->assertSame(['20 - Hospital'], $ejecucion->sinLeer);
        $this->assertSame(['9'], array_column($this->query()->ejecucion(self::filtros(['dependencias' => ['9']]))->bases[0]->dependencias, 'codigo'));
        $this->assertSame([], $this->query()->ejecucion(self::filtros(['secciones' => ['16']]))->sinLeer);
    }

    public function test_lo_anterior_al_rango_va_aparte_y_el_inicial_siempre_en_el_rango(): void
    {
        $valores = self::filas($this->query()->ejecucion(self::filtros(['fecha_inicial' => '2025-04-01'])))[self::PREDIAL]->valores;

        $this->assertEquals([1200, 0, 0, 118], [$valores->periodo->inicial, $valores->periodo->adicion, $valores->periodo->reduccion, $valores->periodo->recaudo]);
        $this->assertEquals([0, 300, 100, 400], [$valores->anterior->inicial, $valores->anterior->adicion, $valores->anterior->reduccion, $valores->anterior->recaudo]);
        // El definitivo del rango no cuenta lo anterior, como en la legacy.
        $this->assertSame(1200.0, $valores->pantalla()['definitivo']);
    }

    public function test_filtra_por_medio_fuente_y_clasificador(): void
    {
        $codigos = fn (array $filtros): array => array_values(array_filter(array_map(strval(...), array_keys(self::filas($this->query()->ejecucion(self::filtros($filtros))))), static fn (string $codigo): bool => str_contains($codigo, '-')));

        $this->assertSame(['1.1.01.01-1.3.2-16-1-SSF'], $codigos(['medio_pago' => 'SSF']));
        $this->assertSame(['1.1.02.05.001-1.3.2-16-1-CSF', '1.2.10.02-1.3.2-16-1-CSF'], $codigos(['fuentes' => ['1.3.2'], 'medio_pago' => 'CSF']));
        // El clasificador viejo guarda cuenta-fuente: vale para todas las vigencias.
        $this->assertSame([self::PREDIAL, '1.1.01.01-1.2.1-16-2-CSF'], $codigos(['clasificadores' => ['7']]));
        $this->db->table('ccpet_clasificadoringresos_det')->update(['rubros' => self::PREDIAL]);
        $this->assertSame([self::PREDIAL], $codigos(['clasificadores' => ['7']]));
    }

    public function test_las_graficas_suman_lo_mismo_que_la_tabla(): void
    {
        $leido = $this->query()->mensual(self::filtros());
        $graficas = GraficasIngresos::construir($leido);

        $this->assertSame(1425.0, $graficas['resumen']['recaudo']);
        $this->assertSame(1425.0, array_sum(array_column($graficas['mensual'], 'recaudo')));
        $meses = array_column($graficas['mensual'], null, 'nombre');
        $this->assertCount(12, $meses);
        $this->assertSame([1700.0, 2480.0, 2480.0], [$meses['Febrero']['definitivo'], $meses['Marzo']['definitivo'], $meses['Diciembre']['definitivo']]);
        $this->assertSame([900.0, 120.0], [$meses['Marzo']['adicion'], $meses['Marzo']['reduccion']]);
        $this->assertSame(60.0, $meses['Junio']['recaudo']);
        $this->assertSame(['20 - Hospital'], $leido['sin_leer']);
        $origenes = array_unique(array_column($leido['total'], 'origen'));
        $this->assertContains('reservas', $origenes);
        $this->assertContains('retenciones de industria y comercio', $origenes);
    }

    public function test_las_opciones_de_los_filtros(): void
    {
        $opciones = $this->query()->opciones();

        $this->assertSame('16', $opciones['base']);
        $this->assertEqualsCanonicalizing(['16', '9'], array_column($opciones['bases'][0]['dependencias'], 'codigo'));
        $this->assertSame(['20 - Hospital'], $opciones['sin_leer']);
        $this->assertSame(['1', '2'], array_column($opciones['vigencias_gasto'], 'codigo'));
        $this->assertSame([['codigo' => '7', 'nombre' => 'Predial ICLD']], $opciones['clasificadores']);
        $this->assertSame(['2025'], $opciones['vigencias']);
        $this->assertContains('1.2.1', array_column($this->query()->fuentes('2025'), 'codigo'));
    }
}
