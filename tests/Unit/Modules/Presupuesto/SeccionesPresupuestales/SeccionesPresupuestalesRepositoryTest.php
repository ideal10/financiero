<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SeccionesPresupuestales;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Presupuesto\SeccionesPresupuestales\FiltrosSecciones;
use Modules\Presupuesto\SeccionesPresupuestales\InvalidSeccionPresupuestal;
use Modules\Presupuesto\SeccionesPresupuestales\SeccionesPresupuestalesRepository;
use Modules\Presupuesto\SeccionesPresupuestales\SeccionPresupuestal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Datos: 16 ADMINISTRACION CENTRAL (id 1), 05 CONCEJO, externa (id 2) y
 * 18 PERSONERIA, externa e inactiva (id 3). Ninguna en uso.
 */
final class SeccionesPresupuestalesRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    private Connection $db;

    protected function setUp(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        foreach ([
            'CREATE TABLE pptouniejecu (id_cc VARCHAR(2) NOT NULL, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, entidad VARCHAR(1) NOT NULL, id INT NOT NULL AUTO_INCREMENT PRIMARY KEY)',
            'CREATE TABLE pptoseccion_presupuestal (id_unidad_ejecutora VARCHAR(2))',
            'CREATE TABLE plan_banco_proyectos (seccion VARCHAR(5))',
            'CREATE TABLE hum_contratos_ptto_pagos (unidad VARCHAR(10))',
            'CREATE TABLE ccpetadicion_inversion (id_unidad_ejecutora VARCHAR(2))',
            'CREATE TABLE hum_funcionarios (item VARCHAR(20), descripcion VARCHAR(200))',
            "CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('pptouniejecu')->insert([
            ['id_cc' => '16', 'nombre' => 'ADMINISTRACION CENTRAL', 'estado' => 'S', 'entidad' => 'S'],
            ['id_cc' => '05', 'nombre' => 'CONCEJO', 'estado' => 'S', 'entidad' => 'N'],
            ['id_cc' => '18', 'nombre' => 'PERSONERIA', 'estado' => 'N', 'entidad' => 'N'],
        ]);
    }

    private function repositorio(): SeccionesPresupuestalesRepository
    {
        return new SeccionesPresupuestalesRepository($this->db);
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(13, 473, 7, '10.0.0.1', '2026-12-22 10:00:00');
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function crear(array $cambios): int
    {
        return $this->repositorio()->crear(SeccionPresupuestal::fromInput(SeccionPresupuestalTest::envio($cambios)), self::auditoria(), 'Secciones presupuestales: crear');
    }

    /**
     * @param  array<string, mixed>  $cambios  sobre lo guardado
     */
    private function editar(int $id, array $cambios): bool
    {
        $actual = $this->repositorio()->encontrar($id)?->toArray() ?? SeccionPresupuestalTest::envio();

        return $this->repositorio()->editar($id, SeccionPresupuestal::fromInput($cambios + $actual), self::auditoria(), 'Secciones presupuestales: editar');
    }

    private function rechaza(callable $accion, string $campo): void
    {
        $antes = $this->db->table('pptouniejecu')->orderBy('id')->get()->all();
        try {
            $accion();
            $this->fail('Se esperaba un error.');
        } catch (InvalidSeccionPresupuestal $error) {
            $this->assertSame($campo, $error->campo, $error->getMessage());
        }
        $this->assertEquals($antes, $this->db->table('pptouniejecu')->orderBy('id')->get()->all());
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    /** Con letras, la legacy fallaba. */
    public function test_crea_y_deja_auditoria(): void
    {
        $id = $this->crear(['codigo' => 'b2', 'tipo' => 'N']);

        $this->assertSame(['codigo' => 'B2', 'nombre' => 'FONDO DE SALUD', 'tipo' => 'N', 'estado' => 'S'], $this->repositorio()->encontrar($id)?->toArray());
        $auditoria = $this->db->table('auditoria')->sole();
        $this->assertSame(['crear', (string) $id, 7], [$auditoria->accion, $auditoria->consecutivo, (int) $auditoria->usuario_id]);
        $this->assertStringContainsString('FONDO DE SALUD', $auditoria->detalle);
        $this->assertStringContainsString('Externa', $auditoria->detalle);
    }

    public function test_el_codigo_no_se_repite_ni_con_un_cero_adelante_ni_con_una_inactiva(): void
    {
        $this->rechaza(fn () => $this->crear(['codigo' => '16']), 'codigo');
        $this->rechaza(fn () => $this->crear(['codigo' => '5']), 'codigo');
        $this->rechaza(fn () => $this->crear(['codigo' => '18']), 'codigo');
        $this->rechaza(fn () => $this->editar(1, ['codigo' => '05']), 'codigo');
    }

    public function test_edita_y_la_auditoria_dice_solo_lo_que_cambio(): void
    {
        $this->assertTrue($this->editar(1, ['nombre' => 'Alcaldía', 'estado' => 'N']));

        $this->assertSame(['codigo' => '16', 'nombre' => 'ALCALDIA', 'tipo' => 'S', 'estado' => 'N'], $this->repositorio()->encontrar(1)?->toArray());
        $auditoria = $this->db->table('auditoria')->sole();
        $this->assertSame(['editar', '1'], [$auditoria->accion, $auditoria->consecutivo]);
        $this->assertStringContainsString('ALCALDIA', $auditoria->detalle);
        $this->assertStringContainsString('Inactiva', $auditoria->detalle);
        $this->assertStringNotContainsString('Tipo de entidad', $auditoria->detalle);
    }

    public function test_guardar_sin_cambios_no_escribe(): void
    {
        $this->assertFalse($this->editar(1, []));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_no_edita_una_que_no_existe(): void
    {
        $this->rechaza(fn () => $this->editar(99, []), '');
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function usos(): iterable
    {
        yield 'dependencias' => ['pptoseccion_presupuestal', ['id_unidad_ejecutora' => '16']];
        yield 'banco de proyectos' => ['plan_banco_proyectos', ['seccion' => '16']];
        yield 'contratos laborales' => ['hum_contratos_ptto_pagos', ['unidad' => '16']];
        yield 'adiciones de inversión' => ['ccpetadicion_inversion', ['id_unidad_ejecutora' => '16']];
        yield 'funcionarios' => ['hum_funcionarios', ['item' => 'UNIEJECUTORA', 'descripcion' => '16']];
    }

    /**
     * @param  array<string, string>  $fila
     */
    #[DataProvider('usos')]
    public function test_el_codigo_en_uso_no_se_cambia_pero_lo_demas_si(string $tabla, array $fila): void
    {
        $this->db->table($tabla)->insert($fila);

        $seccion = $this->repositorio()->encontrar(1);
        $this->assertNotNull($seccion);
        $this->assertSame([(string) $this->dataName()], $this->repositorio()->usos($seccion));
        $this->rechaza(fn () => $this->editar(1, ['codigo' => '40']), 'codigo');
        $this->assertTrue($this->editar(1, ['nombre' => 'Otra']));
    }

    public function test_el_codigo_sin_uso_se_cambia(): void
    {
        // Otro dato del funcionario con el mismo texto no es un uso.
        $this->db->table('hum_funcionarios')->insert(['item' => 'SECCIONPRESUP', 'descripcion' => '16']);

        $this->assertTrue($this->editar(1, ['codigo' => '40']));
        $this->assertSame('40', $this->repositorio()->encontrar(1)?->codigo);
    }

    public function test_busca_por_texto_tipo_y_estado_en_el_orden_de_creacion(): void
    {
        $codigos = fn (FiltrosSecciones $filtros): array => array_column($this->repositorio()->buscar($filtros)['filas'], 'codigo');

        $this->assertSame(['16', '05', '18'], $codigos(new FiltrosSecciones()));
        $this->assertSame(['05'], $codigos(new FiltrosSecciones(texto: 'conce')));
        $this->assertSame(['18'], $codigos(new FiltrosSecciones(texto: '18')));
        $this->assertSame([], $codigos(new FiltrosSecciones(texto: '%')));
        $this->assertSame(['05', '18'], $codigos(new FiltrosSecciones(tipo: 'N')));
        $this->assertSame(['18'], $codigos(new FiltrosSecciones(estado: 'N')));
    }

    public function test_pagina_los_resultados(): void
    {
        $pagina = $this->repositorio()->buscar(new FiltrosSecciones(porPagina: 2, pagina: 9));

        $this->assertSame([3, 2, 2, ['18']], [$pagina['total'], $pagina['paginas'], $pagina['pagina'], array_column($pagina['filas'], 'codigo')]);
        $this->assertCount(3, $this->repositorio()->buscar(new FiltrosSecciones(porPagina: 0))['filas']);
    }

    public function test_las_vecinas(): void
    {
        $this->assertSame(['anterior' => 0, 'siguiente' => 2], $this->repositorio()->vecinos(1));
        $this->assertSame(['anterior' => 2, 'siguiente' => 0], $this->repositorio()->vecinos(3));
    }
}
