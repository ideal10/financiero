<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Dependencias;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;
use Modules\Presupuesto\Dependencias\Dependencia;
use Modules\Presupuesto\Dependencias\DependenciasRepository;
use Modules\Presupuesto\Dependencias\FiltrosDependencias;
use Modules\Presupuesto\Dependencias\InvalidDependencia;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Datos: secciones 16 y 05 activas y 18 inactiva; dependencias 16 de 2025
 * (id 1), 16 de 2026 (id 2, con presupuesto inicial de gastos y un CDP),
 * 21 de 2026 inactiva (id 3) y 30 de 2024 en una sección que no existe (id 4).
 */
final class DependenciasRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    private Connection $db;

    protected function setUp(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $movimiento = fn (string $tabla, string $columna): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, {$columna} VARCHAR(3), vigencia VARCHAR(4))";
        foreach ([
            "CREATE TABLE pptoseccion_presupuestal (id_seccion_presupuestal VARCHAR(2) NOT NULL, id_unidad_ejecutora VARCHAR(2) NOT NULL, nombre VARCHAR(50) NOT NULL,
                estado ENUM('S','N') NOT NULL, aesgpriet VARCHAR(15) NOT NULL, id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia INT NOT NULL)",
            'CREATE TABLE pptouniejecu (id_cc VARCHAR(2) NOT NULL, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, id INT NOT NULL AUTO_INCREMENT PRIMARY KEY)',
            'CREATE TABLE aesgpriet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, entidad VARCHAR(100) NOT NULL, nombre_entidad VARCHAR(500) NOT NULL)',
            "CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            $movimiento('ccpetinicialing', 'seccion_presupuestal'),
            $movimiento('ccpetinicialgastosfun', 'seccion_presupuestal'),
            $movimiento('ccpproyectospresupuesto', 'idunidadej'),
            $movimiento('ccpet_adiciones', 'seccion_presupuestal'),
            $movimiento('ccpet_reducciones', 'seccion_presupuestal'),
            $movimiento('ccpet_traslados', 'seccion_presupuestal'),
            $movimiento('ccpetcdp_detalle', 'seccion_presupuestal'),
            $movimiento('ccpetrp_detalle', 'seccion_presupuestal'),
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('pptouniejecu')->insert([
            ['id_cc' => '16', 'nombre' => 'ADMINISTRACION CENTRAL', 'estado' => 'S'],
            ['id_cc' => '05', 'nombre' => 'CONCEJO', 'estado' => 'S'],
            ['id_cc' => '18', 'nombre' => 'PERSONERIA', 'estado' => 'N'],
        ]);
        $this->db->table('aesgpriet')->insert([['entidad' => 'E1', 'nombre_entidad' => 'Hospital'], ['entidad' => str_repeat('9', 16), 'nombre_entidad' => 'Larga']]);
        $this->db->table('pptoseccion_presupuestal')->insert([
            self::fila('16', '16', 'CENTRAL VIEJA', 'S', 2025),
            self::fila('16', '16', 'CENTRAL', 'S', 2026),
            self::fila('21', '16', 'SALUD', 'N', 2026),
            self::fila('30', '99', 'SIN SECCION', 'S', 2024),
        ]);
        $this->db->table('ccpetinicialgastosfun')->insert(['seccion_presupuestal' => '16', 'vigencia' => '2026']);
        $this->db->table('ccpetcdp_detalle')->insert(['seccion_presupuestal' => '16', 'vigencia' => '2026']);
    }

    /**
     * @return array<string, int|string>
     */
    private static function fila(string $codigo, string $seccion, string $nombre, string $estado, int $vigencia): array
    {
        return ['id_seccion_presupuestal' => $codigo, 'id_unidad_ejecutora' => $seccion, 'nombre' => $nombre, 'estado' => $estado, 'aesgpriet' => '', 'vigencia' => $vigencia];
    }

    private function repositorio(): DependenciasRepository
    {
        return new DependenciasRepository($this->db);
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(13, 967, 7, '10.0.0.1', '2026-12-22 10:00:00');
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function crear(array $cambios): int
    {
        return $this->repositorio()->crear(Dependencia::fromInput(DependenciaTest::envio($cambios)), self::auditoria(), 'Dependencias: crear');
    }

    /**
     * @param  array<string, mixed>  $cambios  sobre lo guardado
     */
    private function editar(int $id, array $cambios): bool
    {
        $actual = $this->repositorio()->encontrar($id)?->toArray() ?? DependenciaTest::envio();

        return $this->repositorio()->editar($id, Dependencia::fromInput($cambios + $actual), self::auditoria(), 'Dependencias: editar');
    }

    private function rechaza(callable $accion, string $campo): void
    {
        $antes = $this->db->table('pptoseccion_presupuestal')->orderBy('id')->get()->all();
        try {
            $accion();
            $this->fail('Se esperaba un error.');
        } catch (InvalidDependencia $error) {
            $this->assertSame($campo, $error->campo, $error->getMessage());
        }
        $this->assertEquals($antes, $this->db->table('pptoseccion_presupuestal')->orderBy('id')->get()->all());
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    /** La legacy pasaba la sección a número: "05" quedaba "5" y no se encontraba. */
    public function test_crea_con_la_seccion_como_esta_escrita_y_deja_auditoria(): void
    {
        $id = $this->crear(['codigo' => '16', 'vigencia' => '2027', 'entidad' => 'E1']);

        $this->assertSame(
            ['codigo' => '16', 'nombre' => 'ADMINISTRACIÓN CENTRAL', 'seccion' => '05', 'vigencia' => '2027', 'entidad' => 'E1', 'estado' => 'S'],
            $this->repositorio()->encontrar($id)?->toArray(),
        );
        $auditoria = $this->db->table('auditoria')->sole();
        $this->assertSame(['crear', (string) $id, 7], [$auditoria->accion, $auditoria->consecutivo, (int) $auditoria->usuario_id]);
        $this->assertStringContainsString('ADMINISTRACIÓN CENTRAL', $auditoria->detalle);
        $this->assertStringContainsString('2027', $auditoria->detalle);
    }

    /** La legacy dejaba repetir el código en otra sección o si el otro estaba inactivo. */
    public function test_el_codigo_es_unico_en_su_vigencia(): void
    {
        $this->rechaza(fn () => $this->crear(['codigo' => '16', 'seccion' => '05', 'vigencia' => '2026']), 'codigo');
        $this->rechaza(fn () => $this->crear(['codigo' => '21', 'vigencia' => '2026']), 'codigo');
    }

    public function test_5_y_05_son_el_mismo_codigo(): void
    {
        $this->db->table('pptoseccion_presupuestal')->insert(self::fila('05', '05', 'CONCEJO', 'S', 2026));

        $this->rechaza(fn () => $this->crear(['codigo' => '5', 'vigencia' => '2026']), 'codigo');
    }

    public function test_la_seccion_y_la_entidad_deben_existir(): void
    {
        $this->rechaza(fn () => $this->crear(['vigencia' => '2027', 'seccion' => '77']), 'seccion');
        $this->rechaza(fn () => $this->crear(['vigencia' => '2027', 'seccion' => '18']), 'seccion');
        $this->rechaza(fn () => $this->crear(['vigencia' => '2027', 'entidad' => 'E9']), 'entidad');
        $this->rechaza(fn () => $this->crear(['vigencia' => '2027', 'entidad' => str_repeat('9', 16)]), 'entidad');
    }

    public function test_edita_con_auditoria_de_lo_que_cambio_y_nunca_el_codigo(): void
    {
        $this->assertTrue($this->editar(2, ['codigo' => '99', 'nombre' => 'Central nueva', 'estado' => 'N']));

        $this->assertSame(['16', 'CENTRAL NUEVA', 'N'], array_values(array_intersect_key($this->repositorio()->encontrar(2)?->toArray() ?? [], ['codigo' => 1, 'nombre' => 1, 'estado' => 1])));
        $auditoria = $this->db->table('auditoria')->sole();
        $this->assertSame(['editar', '2'], [$auditoria->accion, $auditoria->consecutivo]);
        $this->assertStringContainsString('CENTRAL → CENTRAL NUEVA', $auditoria->detalle);
        $this->assertStringContainsString('Activa → Inactiva', $auditoria->detalle);
        $this->assertStringNotContainsString('Vigencia', $auditoria->detalle);
    }

    public function test_sin_cambios_no_escribe_nada(): void
    {
        $this->assertFalse($this->editar(2, []));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_no_cambia_la_vigencia_si_ya_tiene_movimientos(): void
    {
        $this->assertSame(['presupuesto inicial de gastos', 'CDP'], $this->repositorio()->movimientos($this->repositorio()->encontrar(2) ?? $this->fail()));
        $this->rechaza(fn () => $this->editar(2, ['vigencia' => '2027']), 'vigencia');
    }

    /** La legacy comparaba con un código vacío: al editar nunca encontraba el repetido. */
    public function test_al_cambiar_la_vigencia_no_puede_quedar_repetido(): void
    {
        $this->rechaza(fn () => $this->editar(1, ['vigencia' => '2026']), 'vigencia');
        $this->assertTrue($this->editar(1, ['vigencia' => '2024']));
    }

    /** Una dependencia vieja con una sección que ya no existe se puede corregir sin tocarla. */
    public function test_solo_revisa_la_seccion_si_cambia(): void
    {
        $this->assertTrue($this->editar(4, ['nombre' => 'Corregida']));
        $this->db->table('auditoria')->delete();
        $this->rechaza(fn () => $this->editar(4, ['seccion' => '18']), 'seccion');
    }

    public function test_no_edita_la_que_no_existe(): void
    {
        $this->rechaza(fn () => $this->editar(50, []), '');
    }

    public function test_busca_por_codigo_nombre_seccion_vigencia_y_estado(): void
    {
        $ids = fn (array $filtros): array => array_column($this->repositorio()->buscar(FiltrosDependencias::fromInput($filtros))['filas'], 'id');

        $this->assertSame([4, 3, 2, 1], $ids([]), 'la última primero, y la 4 aunque su sección no exista');
        $this->assertSame([2, 1], $ids(['texto' => '16']));
        $this->assertSame([3], $ids(['texto' => 'alu']));
        $this->assertSame([], $ids(['texto' => '%']));
        $this->assertSame([3, 2], $ids(['vigencia' => '2026', 'seccion' => '16']));
        $this->assertSame([3], $ids(['estado' => 'N']));
    }

    public function test_pagina_los_resultados(): void
    {
        $resultado = $this->repositorio()->buscar(new FiltrosDependencias(porPagina: 3, pagina: 9));

        $this->assertSame([4, 2, 2, [1]], [$resultado['total'], $resultado['paginas'], $resultado['pagina'], array_column($resultado['filas'], 'id')]);
        $this->assertCount(4, $this->repositorio()->buscar(new FiltrosDependencias(porPagina: 0))['filas']);
        $this->assertSame('ADMINISTRACION CENTRAL', $resultado['filas'][0]['nombre_seccion']);
    }

    public function test_vecinos_y_listas(): void
    {
        $this->assertSame(['anterior' => 1, 'siguiente' => 3], $this->repositorio()->vecinos(2));
        $this->assertSame(['anterior' => 4, 'siguiente' => 0], $this->repositorio()->vecinos(PHP_INT_MAX));

        $listas = $this->repositorio()->listas();
        $this->assertSame(['16', '05'], array_column($listas['secciones'], 'codigo'));
        $this->assertSame(['2026', '2025', '2024'], $listas['vigencias']);
        $this->assertContains('99', array_column($this->repositorio()->listas($this->repositorio()->encontrar(4))['secciones'], 'codigo'));
    }

    /** Lo que usan las demás pantallas: un código en dos vigencias sale una vez. */
    public function test_el_catalogo_da_cada_codigo_activo_una_vez_con_su_nombre_mas_reciente(): void
    {
        $this->assertSame(
            [['codigo' => '16', 'nombre' => 'CENTRAL'], ['codigo' => '30', 'nombre' => 'SIN SECCION']],
            (new CatalogoDependencias($this->db))->activas(),
        );

        $this->db->table('pptoseccion_presupuestal')->insert(self::fila('10', '05', 'CONCEJO', 'S', 2026));
        $this->assertSame(['10', '16', '30'], array_column((new CatalogoDependencias($this->db))->activas(), 'codigo'));
        $this->assertSame(['16', '30', '10'], array_column((new CatalogoDependencias($this->db))->activasPorCreacion(), 'codigo'));
        $this->db->table('pptoseccion_presupuestal')->where('id_seccion_presupuestal', '10')->delete();

        $this->editar(2, ['estado' => 'N']);
        $this->assertSame('CENTRAL VIEJA', (new CatalogoDependencias($this->db))->activas()[0]['nombre'], 'gana la activa');
    }

    public function test_unir_con_una_por_codigo_no_repite_ni_pierde_renglones(): void
    {
        $filas = $this->db->select('SELECT det.id, dep.nombre FROM ccpetcdp_detalle det LEFT JOIN '.CatalogoDependencias::UNA_POR_CODIGO.' dep ON dep.id_seccion_presupuestal = det.seccion_presupuestal');
        $this->assertSame(['CENTRAL'], array_column($filas, 'nombre'));

        $this->db->table('ccpetrp_detalle')->insert(['seccion_presupuestal' => '21', 'vigencia' => '2026']);
        $inactiva = $this->db->select('SELECT dep.nombre FROM ccpetrp_detalle det JOIN '.CatalogoDependencias::UNA_POR_CODIGO.' dep ON dep.id_seccion_presupuestal = det.seccion_presupuestal');
        $this->assertSame(['SALUD'], array_column($inactiva, 'nombre'), 'un documento conserva el nombre de una inactiva');
    }
}
