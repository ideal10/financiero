<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Identity\User;
use Modules\Administracion\Auditoria\AuditoriaRepository;
use Modules\Administracion\Auditoria\AuditoriaSearch;
use Modules\Administracion\Auditoria\Desglose;
use Modules\Administracion\Auditoria\GraficasAuditoria;
use Modules\Administracion\Auditoria\RegistroAuditoria;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\ThrowawayDatabase;

final class AuditoriaRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    private AuditoriaRepository $repository;

    protected function setUp(): void
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $con->query('CREATE TABLE modulos (id_modulo INT NOT NULL, nombre VARCHAR(100) NOT NULL)');
        $con->query('CREATE TABLE opciones (id_opcion INT NOT NULL PRIMARY KEY, nom_opcion VARCHAR(200) NOT NULL)');
        $con->query("CREATE TABLE auditoria (
            id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir'),
            ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300), fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
        ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $con->query("INSERT INTO modulos VALUES (0, 'Administracion'), (4, 'Tesoreria')");
        $con->query("INSERT INTO opciones VALUES (10, 'Perfiles'), (40, 'Egresos')");
        $con->query("INSERT INTO auditoria (id, modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle) VALUES
            (1, 0, 10, 1, 'editar', '1.1.1.1', 'Permisos por perfil', '2026-01-01 00:00:00', '3', '{\"cabecera\":[\"Perfil|Caja\"],\"detalle\":{\"columnas\":[],\"contenido\":[]}}'),
            (2, 4, 40, 2, 'crear', '1.1.1.1', 'Egresos ccpet', '2026-01-31 23:59:59', '245', ''),
            (3, 4, 40, 2, 'Editar estado', '1.1.1.1', 'Egresos ccpet', '2026-02-01 08:30:00', '245', '[]'),
            (4, 4, 99, 9, 'anular', '1.1.1.1', 'Recibo de caja', '2026-02-01 08:30:00', '2450', '')");

        $this->repository = new AuditoriaRepository($this->throwawayConnection(), new InMemoryUserDirectory(
            new User(1, '1001', 'ana', 'ANA MUÑOZ', null, null, 1, 'Administrador', true),
            new User(2, '2002', 'luis', 'Luis Pérez', null, null, 2, 'Tesorero', true),
        ));
    }

    public function test_it_lists_the_newest_first_with_names_and_whether_there_is_a_detail(): void
    {
        $records = $this->repository->search(new AuditoriaSearch());

        $this->assertSame([4, 3, 2, 1], self::ids($records));
        $this->assertSame([
            'id' => 1, 'modulo' => 'Administracion', 'opcion' => 'Perfiles', 'funcion' => 'Permisos por perfil', 'accion' => 'Editar',
            'usuario' => 'ANA MUÑOZ', 'rol' => 'Administrador', 'consecutivo' => '3', 'fecha' => '01/01/2026 12:00AM', 'ip' => '1.1.1.1', 'con_detalle' => true,
        ], $records[3]->toArray());
        $this->assertFalse($records[1]->hasDetail, 'an empty list is not a detail');
    }

    public function test_a_record_of_a_removed_option_or_an_unknown_user_is_listed(): void
    {
        $record = $this->repository->search(new AuditoriaSearch())[0];

        $this->assertSame(['', 'Usuario 9', ''], [$record->option, $record->userName, $record->roleName]);
    }

    public function test_the_name_of_administracion_is_shown_well_written(): void
    {
        $this->throwawayConnection()->table('modulos')->where('id_modulo', 0)->update(['nombre' => 'Adminstración']);

        $this->assertSame([['id' => 0, 'nombre' => 'Administración'], ['id' => 4, 'nombre' => 'Tesoreria']], $this->repository->modules());
        $this->assertSame('Administración', $this->repository->moduleName(0));
        $this->assertSame('Administración', $this->repository->search(AuditoriaSearch::fromInput(['modulo' => '0']))[0]->module);
        $this->assertSame('Administración', $this->repository->totalsBy(AuditoriaSearch::fromInput(['modulo' => '0']), Desglose::Modulo)[0]['nombre']);
        $this->assertSame('Adminstración', $this->throwawayConnection()->table('modulos')->where('id_modulo', 0)->value('nombre'), 'El catálogo no se toca.');
    }

    public function test_both_dates_are_included_whole(): void
    {
        $this->assertFound([2, 1], ['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31']);
        $this->assertFound([], ['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-01-31']);
    }

    public function test_the_filters_combine(): void
    {
        $this->assertFound([1], ['modulo' => '0']);
        $this->assertFound([3, 2], ['modulo' => '4', 'funcion' => 'Egresos ccpet', 'consecutivo' => '245']);
        $this->assertFound([2], ['consecutivo' => '245', 'accion' => 'crear']);
    }

    public function test_an_action_the_column_did_not_admit_is_found_as_unclassified(): void
    {
        $this->assertFound([3], ['accion' => AuditoriaSearch::SIN_CLASIFICAR]);
        $this->assertSame('Sin clasificar', $this->repository->search(new AuditoriaSearch(action: AuditoriaSearch::SIN_CLASIFICAR))[0]->toArray()['accion']);
    }

    public function test_the_user_is_found_by_name_document_or_role_without_accents_or_case(): void
    {
        $this->assertFound([1], ['usuario' => 'munoz']);
        $this->assertFound([3, 2], ['usuario' => 'PEREZ']);
        $this->assertFound([3, 2], ['usuario' => '2002']);
        $this->assertFound([1], ['usuario' => 'administra']);
        $this->assertFound([], ['usuario' => 'nadie']);
    }

    public function test_quotes_are_searched_as_text(): void
    {
        $this->assertFound([], ['consecutivo' => "' OR '1'='1"]);
        $this->assertFound([], ['funcion' => "' OR '1'='1"]);
    }

    /** Peculiaridad que se conserva: el consecutivo se compara con LIKE. */
    public function test_the_reference_accepts_a_percent_sign(): void
    {
        $this->assertFound([4, 3, 2], ['consecutivo' => '245%']);
    }

    public function test_it_pages_and_brings_every_row_without_a_page_size(): void
    {
        $this->assertSame([2, 1], self::ids($this->repository->search(new AuditoriaSearch(page: 2, perPage: 2))));
        $this->assertSame(4, $this->repository->count(new AuditoriaSearch(page: 2, perPage: 2)));
        $this->assertCount(4, $this->repository->search(new AuditoriaSearch(perPage: null)));
    }

    public function test_the_summary_counts_every_page_and_each_user_once(): void
    {
        $this->assertSame([
            'total' => 4,
            'usuarios' => 3,
            'destacado' => ['tipo' => 'modulo', 'nombre' => 'Tesoreria', 'total' => 3, 'porcentaje' => 75.0, 'empatados' => 0],
        ], $this->repository->summary(new AuditoriaSearch(page: 2, perPage: 1))->toArray());
    }

    public function test_the_highlight_goes_one_level_below_the_filters(): void
    {
        $this->assertHighlight(['modulo', 'Administracion', 1], ['accion' => 'editar']);
        $this->assertHighlight(['funcion', 'Egresos ccpet', 2], ['modulo' => '4']);
        $this->assertHighlight(['funcion', 'Recibo de caja', 1], ['modulo' => '4', 'accion' => 'anular']);
        $this->assertHighlight(['accion', 'Anular', 1], ['modulo' => '4', 'funcion' => 'Recibo de caja']);
        $this->assertHighlight(['modulo', '', 0], ['usuario' => 'nadie']);
        $this->assertNull($this->repository->summary(AuditoriaSearch::fromInput(['modulo' => '4', 'funcion' => 'Recibo de caja', 'accion' => 'anular']))->toArray()['destacado']);
    }

    public function test_a_function_is_one_whatever_its_case(): void
    {
        $this->throwawayConnection()->table('auditoria')->where('id', 3)->update(['nombre_funcion' => 'EGRESOS CCPET']);

        $this->assertSame(2, $this->repository->totalsBy(AuditoriaSearch::fromInput(['modulo' => '4']), Desglose::Funcion)[0]['total']);
    }

    public function test_the_charts_follow_the_filters_and_skip_what_they_already_say(): void
    {
        $charts = new GraficasAuditoria($this->repository);

        $all = $charts->of(new AuditoriaSearch());
        $this->assertSame(['tipo' => 'modulo', 'cuantos' => 2, 'barras' => [['nombre' => 'Tesoreria', 'total' => 3], ['nombre' => 'Administracion', 'total' => 1]]], $all['desglose']);
        $this->assertSame(['Anular', 'Crear', 'Editar', 'Sin clasificar'], self::sorted(array_column($all['acciones']['barras'], 'nombre')));
        $this->assertSame(['nombre' => 'Luis Pérez', 'total' => 2], $all['usuarios']['barras'][0]);
        $this->assertContains(['nombre' => 'Usuario 9', 'total' => 1], $all['usuarios']['barras'], 'a removed user keeps its number');
        $this->assertSame(4, array_sum(array_column($all['tiempo']['puntos'], 'total')));

        $function = $charts->of(AuditoriaSearch::fromInput(['modulo' => '4', 'funcion' => 'Egresos ccpet']));
        $this->assertNull($function['desglose']);
        $this->assertSame(2, $function['acciones']['cuantos']);

        $this->assertNull($charts->of(AuditoriaSearch::fromInput(['accion' => 'crear']))['acciones']);
    }

    public function test_a_cell_of_the_heat_map_opens_the_records_it_counted(): void
    {
        // 2026-02-01 08:30 es domingo; 2026-01-01 00:00, jueves.
        $this->assertFound([4, 3], ['dia_semana' => '7', 'hora' => '8']);
        $this->assertFound([4], ['dia_semana' => '7', 'hora' => '8', 'accion' => 'anular']);
        $this->assertFound([1], ['dia_semana' => '4', 'hora' => '0']);
        $this->assertFound([], ['dia_semana' => '7', 'hora' => '9']);
        $this->assertFound([], ['dia_semana' => '1', 'hora' => '8']);
        $this->assertFound([], ['dia_semana' => '7', 'hora' => '8', 'fecha_final' => '2026-01-31']);

        $hours = (new GraficasAuditoria($this->repository))->of(new AuditoriaSearch())['mapa']['horas'];
        foreach ($hours as $day => $totals) {
            foreach ($totals as $hour => $total) {
                $this->assertSame($total, $this->repository->count(new AuditoriaSearch(weekday: $day + 1, hour: $hour)));
            }
        }
    }

    public function test_the_heat_map_and_the_roles_follow_the_filters(): void
    {
        $charts = new GraficasAuditoria($this->repository);

        // Las dos vistas llegan con cualquier rango. Por horario: jueves 01/01 a las 00 y sábado 31/01 a las 23.
        $january = $charts->of(AuditoriaSearch::fromInput(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31']))['mapa'];
        $this->assertSame([1, 1, 2], [$january['horas'][3][0], $january['horas'][5][23], array_sum(array_merge(...$january['horas']))]);
        $this->assertSame(['2026-01-01', '2026-01-31', ['2026-01-01', '2026-01-31']], [$january['fechas']['desde'], $january['fechas']['hasta'], array_keys($january['fechas']['dias'])]);

        $all = $charts->of(new AuditoriaSearch());
        $this->assertSame(4, array_sum(array_merge(...$all['mapa']['horas'])));
        $this->assertSame(['desde' => '2026-01-01', 'hasta' => '2026-02-01', 'dias' => [
            '2026-01-01' => ['total' => 1, 'acciones' => ['Editar' => 1]],
            '2026-01-31' => ['total' => 1, 'acciones' => ['Crear' => 1]],
            '2026-02-01' => ['total' => 2, 'acciones' => ['Sin clasificar' => 1, 'Anular' => 1]],
        ]], $all['mapa']['fechas']);
        $this->assertSame(['Administrador', 'Sin rol', 'Tesorero'], self::sorted(array_column($all['roles'], 'nombre')));

        $one = $charts->of(AuditoriaSearch::fromInput(['usuario' => 'luis']));
        $this->assertSame([
            ['id' => 2, 'nombre' => 'Tesorero', 'total' => 2, 'cuantas' => 1, 'funciones' => [
                ['nombre' => 'Egresos ccpet', 'total' => 2, 'acciones' => ['Sin clasificar' => 1, 'Crear' => 1]],
            ]],
        ], $one['roles']);
        $this->assertSame(['2026-01-31', '2026-02-01'], array_keys($one['mapa']['fechas']['dias']));
        $this->assertSame(2, array_sum(array_column($one['mapa']['fechas']['dias'], 'total')));

        $none = $charts->of(AuditoriaSearch::fromInput(['usuario' => 'nadie']));
        $this->assertSame([[], null], [$none['roles'], $none['mapa']['fechas']]);
    }

    public function test_it_finds_a_record_with_its_detail(): void
    {
        $found = $this->repository->find(1);

        $this->assertSame('ANA MUÑOZ', $found['registro']->userName);
        $this->assertSame([['Perfil', 'Caja']], $found['detalle']->header);
        $this->assertSame([], $this->repository->find(3)['detalle']->header);
        $this->assertNull($this->repository->find(50));
    }

    public function test_it_brings_what_may_be_of_the_same_record_in_order(): void
    {
        $this->throwawayConnection()->insert("INSERT INTO auditoria (id, modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle) VALUES
            (10, 5, 50, 1, 'editar', '', 'Liquidación otros tributos', '2026-03-02 08:00:00', '7', '{\"cabecera\":[\"Valor|15\"]}'),
            (11, 5, 50, 1, 'crear', '', 'Liquidación otros tributos', '2026-03-01 08:00:00', '7', '{\"cabecera\":[\"Valor|12\"]}'),
            (12, 5, 50, 1, 'crear', '', 'Liquidación otros tributos', '2026-03-01 09:00:00', '8', ''),
            (13, 5, 50, 1, 'anular', '', 'Pago terceros', '2026-03-03 08:00:00', '7', ''),
            (14, 1, 795, 1, 'reflejar', '', 'Reflejar liquidación otros tributos', '2026-03-04 08:00:00', '7', ''),
            (15, 1, 60, 1, 'crear', '', 'Consignaciones', '2026-03-05 08:00:00', '7', ''),
            (16, 5, 50, 1, 'editar', '', 'Liquidación otros tributos', '2026-03-06 08:00:00', '', ''),
            (17, 5, 50, 1, 'editar', '', 'Liquidación otros tributos', '2026-03-07 08:00:00', '', '')");
        $ids = fn (int $id): array => self::ids(array_column($this->repository->sameReference($id), 'record'));

        $this->assertSame([11, 10, 13, 14], $ids(10));
        $this->assertSame([11, 10, 14], $ids(14), 'the reflection is made from another option');
        $this->assertSame([16], $ids(16), 'without a number there is no record to follow');
        $this->assertSame([], $ids(999));

        $first = $this->repository->sameReference(10)[0];
        $this->assertSame([5, 50, [['Valor', '12']]], [$first->moduleId, $first->optionId, $first->detail->header]);
    }

    public function test_the_retired_budget_module_is_left_out_of_the_filter(): void
    {
        $this->throwawayConnection()->insert("INSERT INTO modulos VALUES (3, 'Presupuesto'), (11, 'Presupuesto CCPET')");

        $this->assertSame([0, 11, 4], array_column($this->repository->modules(), 'id'));
        $this->assertSame('Presupuesto', $this->repository->moduleName(3));
    }

    public function test_it_lists_the_modules_and_the_functions_with_records(): void
    {
        $this->assertSame([['id' => 0, 'nombre' => 'Administracion'], ['id' => 4, 'nombre' => 'Tesoreria']], $this->repository->modules());
        $this->assertSame(['Tesoreria', ''], [$this->repository->moduleName(4), $this->repository->moduleName(null)]);
        $this->assertSame(['Egresos ccpet', 'Recibo de caja'], $this->repository->functions(4));
        $this->assertSame(['Egresos ccpet', 'Permisos por perfil', 'Recibo de caja'], $this->repository->functions(null));
    }

    /**
     * @param  list<int>  $ids
     * @param  array<string, string>  $input
     */
    private function assertFound(array $ids, array $input): void
    {
        $search = AuditoriaSearch::fromInput($input + ['por_pagina' => '']);

        $this->assertSame($ids, self::ids($this->repository->search($search)));
        $this->assertSame(count($ids), $this->repository->count($search));
    }

    /**
     * @param  array{string, string, int}  $expected  tipo, nombre y total
     * @param  array<string, string>  $input
     */
    private function assertHighlight(array $expected, array $input): void
    {
        $highlight = $this->repository->summary(AuditoriaSearch::fromInput($input))->toArray()['destacado'];

        $this->assertSame($expected, [$highlight['tipo'], $highlight['nombre'], $highlight['total']]);
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        sort($values);

        return $values;
    }

    /**
     * @param  list<RegistroAuditoria>  $records
     * @return list<int>
     */
    private static function ids(array $records): array
    {
        return array_map(static fn (RegistroAuditoria $record): int => $record->id, $records);
    }
}
