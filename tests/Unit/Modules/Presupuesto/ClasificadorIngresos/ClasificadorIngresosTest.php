<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ClasificadorIngresos;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Clasificador\ClasificadorRecorder;
use Modules\Presupuesto\Clasificador\ClasificadorRepository;
use Modules\Presupuesto\Clasificador\ClasificadorSearch;
use Modules\Presupuesto\Clasificador\InvalidClasificador;
use Modules\Presupuesto\Clasificador\NuevoClasificador;
use Modules\Presupuesto\Clasificador\TipoClasificador;
use Modules\Presupuesto\ClasificadorIngresos\RubrosIngresos;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosQuery;
use Modules\Presupuesto\EjecucionIngresos\FilaIngresos;
use Modules\Presupuesto\EjecucionIngresos\FiltrosIngresos;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosDatabase;

/**
 * Los rubros que ofrece la ejecución (ver EjecucionIngresosDatabase), y crear,
 * editar, anular y buscar clasificadores.
 */
final class ClasificadorIngresosTest extends TestCase
{
    use EjecucionIngresosDatabase;

    private const string PREDIAL = '1.1.01.01-1.2.1-16-1-CSF';

    private const string PREDIAL_RESERVA = '1.1.01.01-1.2.1-16-2-CSF';

    /** Solo tiene recaudo, sin presupuesto. */
    private const string SERVICIOS_SGP = '1.1.02.05.001-1.3.2-16-1-CSF';

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
        foreach ([
            "ALTER TABLE ccpet_clasificadoringresos_cab MODIFY nombre VARCHAR(100) NOT NULL, ADD estado VARCHAR(1) NOT NULL DEFAULT '1', ADD user VARCHAR(50) NOT NULL DEFAULT '', ADD fecha_creacion DATE NULL",
            "ALTER TABLE ccpet_clasificadoringresos_det ADD nombre VARCHAR(500) NOT NULL DEFAULT ''",
            'CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT)',
            "INSERT INTO ccpet_parametros_rubro VALUES ('ingreso', 1, 1, 0, 0, 1), ('funcionamiento', 1, 1, 1, 1, 1)",
            "CREATE TABLE auditoria (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular') NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $this->db->statement($sql);
        }
    }

    public function test_it_offers_the_rubros_of_the_execution_written_as_the_budget_parameters_say(): void
    {
        $ejecucion = $this->rubros()->de('2025');

        self::assertSame([self::PREDIAL, self::PREDIAL_RESERVA, '1.1.02.05.001-1.2.1-16-1-CSF', self::SERVICIOS_SGP, '1.2.10.02-1.3.2-16-1-CSF'], array_values(array_diff(array_keys($ejecucion['rubros']), ['1.1.01.01-1.3.2-16-1-SSF'])));
        $predial = $ejecucion['rubros'][self::PREDIAL];
        self::assertSame('1.1.01.01-1.2.1-CSF', $predial['visible']);
        self::assertSame(['1', '1.1', '1.1.01'], $predial['mayores']);
        self::assertSame(['Predial', 'ICLD', 'ADMINISTRACION CENTRAL', 'Vigencia actual'], [$predial['nombre'], $predial['nombre_fuente'], $predial['nombre_dependencia'], $predial['nombre_vigencia']]);
        self::assertSame(['20 - Hospital'], $ejecucion['sin_leer']);
        self::assertSame(['2025'], $this->rubros()->vigencias());
    }

    public function test_a_rubro_of_two_bases_comes_once(): void
    {
        $dos = new RubrosIngresos($this->db, [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db), new SeccionRed('17', 'Otra', fn (): Connection => $this->db)]);

        self::assertSame(array_keys($this->rubros()->de('2025')['rubros']), array_keys($dos->de('2025')['rubros']));
    }

    public function test_an_old_rubro_keeps_its_code(): void
    {
        $viejo = $this->rubros()->describirCodigo('1.1.01.01-1.2.1');

        self::assertSame(['1.1.01.01-1.2.1', '1.1.01.01-1.2.1', false, 'Predial'], [$viejo['codigo'], $viejo['visible'], $viejo['completo'], $viejo['nombre']]);
    }

    public function test_it_creates_with_the_parent_accounts_first_and_the_full_codes(): void
    {
        $numero = $this->crear([self::SERVICIOS_SGP, self::PREDIAL]);

        self::assertSame(
            ['nombre' => 'Propios', 'estado' => '1', 'user' => 'ANA', 'fecha_creacion' => '2025-12-25'],
            (array) $this->db->table('ccpet_clasificadoringresos_cab')->where('id', $numero)->first(['nombre', 'estado', 'user', 'fecha_creacion']),
        );
        self::assertSame(
            [['1', 'A', 'Ingresos'], ['1.1', 'A', 'Ingresos corrientes'], ['1.1.01', 'A', 'Tributarios'], ['1.1.02', 'A', 'No tributarios'], ['1.1.02.05', 'A', 'Venta de bienes y servicios'], [self::SERVICIOS_SGP, 'C', 'Servicios'], [self::PREDIAL, 'C', 'Predial']],
            $this->detalle($numero),
        );
        $auditoria = $this->db->table('auditoria')->first();
        self::assertSame(['crear', (string) $numero, 'Clasificadores de ingresos', 3], [$auditoria->accion, $auditoria->consecutivo, $auditoria->nombre_funcion, $auditoria->modulo_id]);
        self::assertSame(['Clasificador|8', 'Fecha|2025-12-25', 'Nombre|Propios', 'Rubros|2'], json_decode($auditoria->detalle, true)['cabecera']);
        self::assertSame([self::SERVICIOS_SGP.'|Servicios', self::PREDIAL.'|Predial'], json_decode($auditoria->detalle, true)['detalle']['contenido']);
    }

    public function test_it_rejects_a_rubro_outside_the_execution(): void
    {
        try {
            $this->crear([self::PREDIAL, '9.9-1.2.1-16-1-CSF']);
            self::fail('Se guardó un rubro que no está en la ejecución.');
        } catch (InvalidClasificador $e) {
            self::assertStringContainsString('9.9-1.2.1-16-1-CSF', $e->getMessage());
        }
        self::assertSame(1, $this->db->table('ccpet_clasificadoringresos_cab')->count());
        self::assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_editing_keeps_the_old_rubros_and_audits_only_what_changed(): void
    {
        $this->db->table('ccpet_clasificadoringresos_det')->insert(['id_clasificador' => 7, 'rubros' => '8.8-1.2.1-16-1-CSF', 'tipo' => 'C']);

        self::assertTrue($this->recorder()->update(7, new NuevoClasificador('Predial ICLD', ['8.8-1.2.1-16-1-CSF', self::PREDIAL]), self::auditoria()));

        self::assertSame(['8.8-1.2.1-16-1-CSF', self::PREDIAL], $this->repository()->find(7)['items'] ?? null);
        $detalle = json_decode($this->db->table('auditoria')->value('detalle'), true);
        self::assertSame(['Clasificador|7'], $detalle['cabecera']);
        self::assertSame(['Eliminada|1.1.01.01-1.2.1|Predial', 'Agregada|'.self::PREDIAL.'|Predial'], $detalle['detalle']['contenido']);
    }

    public function test_saving_without_changes_writes_nothing(): void
    {
        self::assertFalse($this->recorder()->update(7, new NuevoClasificador('Predial ICLD', ['1.1.01.01-1.2.1']), self::auditoria()));

        self::assertSame(0, $this->db->table('auditoria')->count());
        self::assertSame(2, $this->db->table('ccpet_clasificadoringresos_det')->count());
    }

    public function test_an_annulled_one_is_not_edited_or_annulled_again(): void
    {
        $this->recorder()->annul(7, self::auditoria());

        self::assertSame('N', $this->repository()->find(7)['status'] ?? null);
        self::assertContains('Estado|Activo → Anulado', json_decode($this->db->table('auditoria')->value('detalle'), true)['cabecera']);
        foreach ([
            fn () => $this->recorder()->annul(7, self::auditoria()),
            fn () => $this->recorder()->update(7, new NuevoClasificador('Otro', [self::PREDIAL]), self::auditoria()),
            fn () => $this->recorder()->annul(99, self::auditoria()),
        ] as $accion) {
            try {
                $accion();
                self::fail('Se cambió un clasificador que no se puede cambiar.');
            } catch (InvalidClasificador) {
            }
        }
        self::assertSame(1, $this->db->table('auditoria')->count());
    }

    public function test_it_searches_by_number_text_date_and_status(): void
    {
        $this->crear([self::SERVICIOS_SGP]);
        $this->recorder()->annul(7, self::auditoria());
        $buscar = fn (array $filtros): array => array_column($this->repository()->search(ClasificadorSearch::fromInput($filtros))['rows'], 'number');

        self::assertSame([8, 7], $buscar([]));
        self::assertSame([7], $buscar(['numero' => '7', 'estado' => 'S', 'texto' => 'nada']));
        self::assertSame([7], $buscar(['texto' => 'predial', 'fecha_inicial' => '2030-01-01']));
        self::assertSame([8], $buscar(['texto' => '1.1.02.05']));
        self::assertSame([], $buscar(['texto' => '%']));
        self::assertSame([8], $buscar(['fecha_inicial' => '2025-12-25', 'fecha_final' => '2025-12-25']));
        self::assertSame([7], $buscar(['estado' => 'N']));
        self::assertSame(['count' => 1, 'amount' => 0.0], $this->repository()->statusTotals(ClasificadorSearch::fromInput(['estado' => 'N']))['S']);
        self::assertSame(['previous' => 7, 'next' => null], $this->repository()->neighbors(8));
    }

    public function test_the_general_execution_finds_an_account_with_an_auxiliary(): void
    {
        $this->db->table('ccpet_clasificadoringresos_det')->update(['rubros' => '1.1.01.01-01-1.2.1-16-1-CSF']);
        $this->db->table('pptorecibocajappto')->where('idrecibo', 1)->where('valor', 400)->update(['cuenta' => '1.1.01.01-01']);

        $filas = (new EjecucionIngresosQuery($this->db, [$this->alcaldia()]))
            ->ejecucion(FiltrosIngresos::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'clasificador' => '7']))->filas;

        self::assertSame(['1.1.01.01-01'], array_values(array_map(fn (FilaIngresos $fila): string => $fila->codigo, array_filter($filas, fn (FilaIngresos $fila): bool => $fila->tipo === FilaIngresos::RUBRO))));
    }

    public function test_the_input_needs_a_name_and_rubros(): void
    {
        $nuevo = NuevoClasificador::fromInput(['nombre' => '  Rentas   propias ', 'vigencia' => '2025', 'rubros' => json_encode(['a-b', 'a-b', '', 3])]);
        self::assertSame(['Rentas propias', ['a-b'], '2025'], [$nuevo->nombre, $nuevo->rubros, $nuevo->vigencia]);

        foreach ([['nombre' => ' ', 'rubros' => '["a-b"]'], ['nombre' => str_repeat('ñ', 101), 'rubros' => '["a-b"]'], ['nombre' => 'Rentas', 'rubros' => '[]'], ['nombre' => 'Rentas', 'rubros' => 'x']] as $entrada) {
            try {
                NuevoClasificador::fromInput($entrada);
                self::fail('Se aceptó una entrada incompleta.');
            } catch (InvalidClasificador $e) {
                self::assertNotSame('', $e->getMessage());
            }
        }
    }

    /**
     * @param  list<string>  $rubros
     */
    private function crear(array $rubros): int
    {
        return $this->recorder()->create(new NuevoClasificador('Propios', $rubros, '2025'), 'ANA', '2025-12-25', self::auditoria());
    }

    /**
     * @return list<list<string>>
     */
    private function detalle(int $numero): array
    {
        return array_values(array_map(
            static fn (object $fila): array => [$fila->rubros, $fila->tipo, $fila->nombre],
            $this->db->table('ccpet_clasificadoringresos_det')->where('id_clasificador', $numero)->orderBy('id')->get()->all(),
        ));
    }

    private function alcaldia(): SeccionRed
    {
        return new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db);
    }

    private function rubros(): RubrosIngresos
    {
        return new RubrosIngresos($this->db, [$this->alcaldia(), new SeccionRed('20', 'Hospital', fn (): Connection => throw new RuntimeException('sin base'))]);
    }

    private function recorder(): ClasificadorRecorder
    {
        return new ClasificadorRecorder($this->db, $this->rubros());
    }

    private function repository(): ClasificadorRepository
    {
        return new ClasificadorRepository($this->db, TipoClasificador::Ingresos);
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(3, 895, 1, '127.0.0.1', '2025-12-25 10:00:00');
    }
}
