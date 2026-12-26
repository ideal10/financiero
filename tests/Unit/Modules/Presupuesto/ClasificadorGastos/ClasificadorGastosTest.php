<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ClasificadorGastos;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Clasificador\ClasificadorRecorder;
use Modules\Presupuesto\Clasificador\ClasificadorRepository;
use Modules\Presupuesto\Clasificador\ClasificadorSearch;
use Modules\Presupuesto\Clasificador\InvalidClasificador;
use Modules\Presupuesto\Clasificador\NuevoClasificador;
use Modules\Presupuesto\Clasificador\TipoClasificador;
use Modules\Presupuesto\ClasificadorGastos\RubrosGastos;
use Modules\Presupuesto\EjecucionCuipo\EjecucionCuipoQuery;
use Modules\Presupuesto\EjecucionCuipo\FiltrosCuipo;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastosCpc\EjecucionGastosCpcQuery;
use Modules\Presupuesto\EjecucionGastosCpc\FiltrosGastosCpc;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaQuery;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionInversion\EjecucionInversionQuery;
use Modules\Presupuesto\EjecucionInversion\FiltrosInversion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaDatabase;

/**
 * Los rubros que ofrece la ejecución de gastos por dependencia (ver
 * EjecucionDependenciaDatabase), guardarlos en un clasificador y filtrar con él
 * cada una de las ejecuciones de gastos.
 */
final class ClasificadorGastosTest extends TestCase
{
    use EjecucionDependenciaDatabase;

    private const string SUELDO = '2.1.1.01-1.2.1-16-1-CSF';

    private const string PRIMAS = '2.1.1.02-1.2.1-16-1-CSF';

    private const string INTERESES = '2.2.1.01-1.2.1-21-1-CSF';

    private const string ARCHIVO_M1 = '459903100-B1-M1-1.2.1-16-1-CSF';

    private const string ARCHIVO_SGP = '459903100-B1-1.3.2-16-1-CSF';

    private const string ARCHIVO_SSF = '459903100-B1-1.3.2-16-1-SSF';

    private const array RANGO = ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31'];

    protected function setUp(): void
    {
        $this->dependenciaDatabase();
        foreach ([
            "ALTER TABLE ccpet_clasificadorgastos_cab MODIFY nombre VARCHAR(100) NOT NULL, MODIFY estado VARCHAR(1) NOT NULL, ADD user VARCHAR(50) NOT NULL DEFAULT '', ADD fecha_creacion DATE NULL",
            "ALTER TABLE ccpet_clasificadorgastos_det MODIFY rubros VARCHAR(100) NOT NULL, ADD nombre VARCHAR(500) NOT NULL DEFAULT ''",
            "CREATE TABLE auditoria (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular') NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            // Lo que leen las otras ejecuciones y la de por dependencia no.
            "ALTER TABLE ccpet_adiciones ADD tipo_cuenta VARCHAR(1) NOT NULL DEFAULT 'G', ADD estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            "ALTER TABLE ccpet_reducciones ADD tipo_cuenta VARCHAR(1) NOT NULL DEFAULT 'G', ADD estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            "ALTER TABLE ccpet_traslados ADD estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            "ALTER TABLE ccpetrp ADD estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            "ALTER TABLE ccpetcdp_detalle ADD productoservicio VARCHAR(20) NOT NULL DEFAULT ''",
            "ALTER TABLE ccpetrp_detalle ADD productoservicio VARCHAR(20) NOT NULL DEFAULT ''",
            "ALTER TABLE tesoordenpago_det ADD productoservicio VARCHAR(20) NOT NULL DEFAULT ''",
            "ALTER TABLE tesoegresosnomina_det ADD productoservicio VARCHAR(20) NOT NULL DEFAULT ''",
            "ALTER TABLE tesoegresosnomina ADD vigencia VARCHAR(4) NOT NULL DEFAULT '2025'",
            "ALTER TABLE humnomina_aprobado ADD fecha DATE NOT NULL DEFAULT '2025-03-03'",
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('ccpet_adiciones')->where('cuenta', 'like', '1%')->update(['tipo_cuenta' => 'I']);
    }

    public function test_it_offers_the_rubros_of_the_execution_by_dependency(): void
    {
        $rubros = $this->rubros();
        $ejecucion = $rubros->de('2025');

        self::assertEqualsCanonicalizing([self::SUELDO, self::PRIMAS, self::INTERESES, self::ARCHIVO_M1, self::ARCHIVO_SGP, self::ARCHIVO_SSF], array_keys($ejecucion['rubros']));
        self::assertSame(['20 - Hospital'], $ejecucion['sin_leer']);

        $sueldo = $ejecucion['rubros'][self::SUELDO];
        self::assertSame(['2', '2.1', '2.1.1'], $sueldo['mayores']);
        self::assertSame(['funcionamiento', 'ADMINISTRACION CENTRAL', 'Vigencia actual'], [$sueldo['clase'], $sueldo['nombre_dependencia'], $sueldo['nombre_vigencia']]);
        self::assertStringContainsString('Sueldo básico', $sueldo['nombre']);

        $archivo = $ejecucion['rubros'][self::ARCHIVO_M1];
        self::assertSame(['45', '45.99', '45.99.1000', '45.99.1000.031', '45.99.1000.031.00'], $archivo['mayores']);
        self::assertSame('45.99.1000.031.00', $archivo['cuenta']);
        self::assertSame(['inversion', 'B1', 'M1'], [$archivo['clase'], $archivo['bpin'], $archivo['meta']]);
        self::assertStringStartsWith('45.99.1000.031.00-B1', $archivo['visible']);
        self::assertSame(['459903100-B1-1.2.1-16-1-CSF', '459903100-B1-1.2.1'], $archivo['cubierto_por']);
        self::assertSame('Producto: SERVICIO DE ARCHIVO', $rubros->cuentasMayores($ejecucion['rubros'])['45.99.1000.031'] ?? null);
    }

    public function test_the_old_codes_are_described_as_they_are(): void
    {
        $viejo = $this->rubros()->describirCodigo('2.1.1.01-1.2.1');
        self::assertSame(['2.1.1.01-1.2.1', '2.1.1.01-1.2.1', false, '2.1.1.01', '1.2.1', []], [$viejo['codigo'], $viejo['visible'], $viejo['completo'], $viejo['cuenta'], $viejo['fuente'], $viejo['cubierto_por']]);

        $viejo = $this->rubros()->describirCodigo('459903100-B1-1.3.2');
        self::assertSame(['459903100-B1-1.3.2', false, 'inversion', '45.99.1000.031.00', 'B1', '1.3.2'], [$viejo['visible'], $viejo['completo'], $viejo['clase'], $viejo['cuenta'], $viejo['bpin'], $viejo['fuente']]);
    }

    public function test_it_creates_edits_annuls_and_finds_in_its_own_tables(): void
    {
        $numero = $this->crear([self::ARCHIVO_M1, self::SUELDO]);

        $repositorio = new ClasificadorRepository($this->db, TipoClasificador::Gastos);
        self::assertSame([self::ARCHIVO_M1, self::SUELDO], $repositorio->find($numero)['items'] ?? null);
        self::assertSame(
            ['2', '45', '2.1', '45.99', '2.1.1', '45.99.1000', '45.99.1000.031', '45.99.1000.031.00'],
            $this->db->table('ccpet_clasificadorgastos_det')->where('id_clasificador', $numero)->where('tipo', 'A')->orderBy('id')->pluck('rubros')->all(),
        );
        self::assertSame(['Clasificadores de gastos'], $this->db->table('auditoria')->pluck('nombre_funcion')->all());

        self::assertTrue($this->recorder()->update($numero, new NuevoClasificador('Archivo', [self::ARCHIVO_M1]), self::auditoria()));
        self::assertSame([$numero], array_column($repositorio->search(ClasificadorSearch::fromInput(['texto' => '459903100-B1-M1']))['rows'], 'number'));
        $this->recorder()->annul($numero, self::auditoria());
        self::assertSame('N', $repositorio->find($numero)['status'] ?? null);
        self::assertSame(['crear', 'editar', 'anular'], $this->db->table('auditoria')->orderBy('id')->pluck('accion')->all());

        $this->expectException(InvalidClasificador::class);
        $this->expectExceptionMessage('la ejecución de gastos');
        $this->crear(['2.9.9-1.2.1-16-1-CSF']);
    }

    /**
     * Cada rubro solo, en cada ejecución: definitivo y compromisos. Las de
     * inversión y CUIPO no traen funcionamiento, y la de CPC no trae inversión.
     */
    public function test_every_execution_of_expenses_filters_by_the_saved_classifier(): void
    {
        foreach ([
            self::SUELDO => ['funcionamiento', 1670.0, 600.0],
            self::PRIMAS => ['funcionamiento', 250.0, 140.0],
            self::INTERESES => ['funcionamiento', 70.0, 0.0],
            self::ARCHIVO_M1 => ['inversion', 1000.0, 700.0],
            self::ARCHIVO_SGP => ['inversion', 400.0, 0.0],
            self::ARCHIVO_SSF => ['inversion', 200.0, 0.0],
        ] as $rubro => [$clase, $definitivo, $compromisos]) {
            $numero = (string) $this->crear([$rubro]);
            $esperado = [$definitivo, $compromisos];
            $deInversion = $clase === 'inversion' ? $esperado : [0.0, 0.0];

            self::assertSame($esperado, $this->porDependencia($numero), "Por dependencia: {$rubro}");
            self::assertSame($esperado, $this->general($numero), "General: {$rubro}");
            self::assertSame($deInversion, $this->inversion($numero), "Inversión: {$rubro}");
            self::assertSame($deInversion, $this->cuipo($numero, FiltrosCuipo::POR_PROYECTO), "CUIPO: {$rubro}");
            self::assertSame($clase === 'inversion' ? [0.0, 0.0] : $esperado, $this->porCpc($numero), "CPC: {$rubro}");
        }
    }

    public function test_a_classifier_with_every_rubro_gives_the_whole_execution(): void
    {
        $numero = (string) $this->crear(array_keys($this->rubros()->de('2025')['rubros']));

        self::assertSame([3590.0, 1440.0], $this->porDependencia($numero));
        self::assertSame($this->porDependencia(''), $this->porDependencia($numero));
        self::assertSame($this->inversion(''), $this->inversion($numero));
        self::assertSame([1600.0, 700.0], $this->inversion($numero));
        self::assertSame($this->cuipo('', FiltrosCuipo::POR_CUENTA), $this->cuipo($numero, FiltrosCuipo::POR_CUENTA));
        // La general y la de CPC leen también la dependencia 9, que está inactiva: 55 de inicial.
        self::assertSame([3645.0, 1440.0], $this->general(''));
        self::assertSame([3590.0, 1440.0], $this->general($numero));
        self::assertSame([2045.0, 740.0], $this->porCpc(''));
        self::assertSame([1990.0, 740.0], $this->porCpc($numero));
    }

    public function test_an_old_classifier_works_in_every_execution(): void
    {
        $this->db->table('ccpet_clasificadorgastos_det')->insert([
            ['id_clasificador' => 7, 'rubros' => '2.1.1.02-1.2.1', 'tipo' => 'C'],
            ['id_clasificador' => 7, 'rubros' => '459903100-B1-1.3.2', 'tipo' => 'C'],
        ]);

        self::assertSame([850.0, 140.0], $this->porDependencia('7'));
        self::assertSame([850.0, 140.0], $this->general('7'));
        self::assertSame([600.0, 0.0], $this->inversion('7'));
        self::assertSame([600.0, 0.0], $this->cuipo('7', FiltrosCuipo::POR_PROYECTO));
        self::assertSame([250.0, 140.0], $this->porCpc('7'));
    }

    public function test_the_executions_offer_only_the_active_ones(): void
    {
        $activos = [['codigo' => '4', 'nombre' => 'Nómina']];

        foreach ([EjecucionDependenciaQuery::class, EjecucionGastosQuery::class, EjecucionInversionQuery::class, EjecucionCuipoQuery::class, EjecucionGastosCpcQuery::class] as $consulta) {
            self::assertSame($activos, (new $consulta($this->db, [$this->alcaldia()]))->opciones()['clasificadores'], $consulta);
        }
    }

    public function test_the_pdf_and_the_spreadsheet_say_which_classifier_filtered(): void
    {
        $filtros = self::RANGO + ['clasificador' => '4'];
        $bases = [$this->alcaldia()];

        foreach ([
            (new EjecucionInversionQuery($this->db, $bases))->ejecucion(FiltrosInversion::desde($filtros)),
            (new EjecucionCuipoQuery($this->db, $bases))->ejecucion(FiltrosCuipo::desde($filtros)),
            (new EjecucionGastosCpcQuery($this->db, $bases))->ejecucion(FiltrosGastosCpc::desde($filtros)),
        ] as $ejecucion) {
            self::assertStringContainsString('Clasificador Nómina', $ejecucion->descripcionFiltros(['clasificador' => 'Nómina']));
        }
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function porDependencia(string $clasificador): array
    {
        $ejecucion = (new EjecucionDependenciaQuery($this->db, [$this->alcaldia()]))->ejecucion(FiltrosDependencia::desde(self::RANGO + ['clasificadores' => [$clasificador]]));
        $total = [0.0, 0.0];
        foreach ($ejecucion->bases as $base) {
            foreach ($base->dependencias as $dependencia) {
                foreach ($dependencia->filas as $fila) {
                    if ($fila->esRubro()) {
                        $total[0] += $fila->valores->definitivo();
                        $total[1] += $fila->valores->pantalla()['compromisos'];
                    }
                }
            }
        }

        return $total;
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function general(string $clasificador): array
    {
        $ejecucion = (new EjecucionGastosQuery($this->db, [$this->alcaldia()]))->ejecucion(FiltrosEjecucion::desde(self::RANGO + ['clasificador' => $clasificador]));

        return self::total($ejecucion->totales()[0]['valores']->completos());
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function inversion(string $clasificador): array
    {
        $ejecucion = (new EjecucionInversionQuery($this->db, [$this->alcaldia()]))->ejecucion(FiltrosInversion::desde(self::RANGO + ['clasificador' => $clasificador]));

        return self::total($ejecucion->totales()[0]['valores']->completos());
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function cuipo(string $clasificador, string $agrupar): array
    {
        return self::total((new EjecucionCuipoQuery($this->db, [$this->alcaldia()]))->ejecucion(FiltrosCuipo::desde(self::RANGO + ['clasificador' => $clasificador, 'agrupar' => $agrupar]))->total->completos());
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function porCpc(string $clasificador): array
    {
        return self::total((new EjecucionGastosCpcQuery($this->db, [$this->alcaldia()]))->ejecucion(FiltrosGastosCpc::desde(self::RANGO + ['clasificador' => $clasificador]))->total->completos());
    }

    /**
     * @param  array<string, float|bool>  $valores
     * @return array{0: float, 1: float}
     */
    private static function total(array $valores): array
    {
        return [(float) $valores['definitivo'], (float) $valores['rp']];
    }

    /**
     * @param  list<string>  $rubros
     */
    private function crear(array $rubros): int
    {
        return $this->recorder()->create(new NuevoClasificador('Prueba', $rubros, '2025'), 'ANA', '2025-12-25', self::auditoria());
    }

    private function alcaldia(): SeccionRed
    {
        return new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db);
    }

    private function rubros(): RubrosGastos
    {
        return new RubrosGastos($this->db, [$this->alcaldia(), new SeccionRed('20', 'Hospital', fn (): Connection => throw new RuntimeException('sin base'))]);
    }

    private function recorder(): ClasificadorRecorder
    {
        return new ClasificadorRecorder($this->db, $this->rubros());
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(3, 895, 1, '127.0.0.1', '2025-12-25 10:00:00');
    }
}
