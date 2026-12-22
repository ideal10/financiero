<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Dependencias;

use Modules\Mipg\Dependencias\DependenciaRecorder;
use Modules\Mipg\Dependencias\DependenciaRepository;
use Modules\Mipg\InvalidParametroMipg;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Mipg\ParametroTables;

final class DependenciaRecorderTest extends TestCase
{
    use ParametroTables;

    public function test_a_new_dependency_gets_the_next_code_and_a_clean_name(): void
    {
        $con = $this->parameterDatabase();

        $this->assertSame('3', (new DependenciaRecorder($con))->create(' tesorería  general', 2, self::auditContext()));

        $this->assertSame(
            ['code' => '3', 'name' => 'Tesoreria General', 'parent' => 2, 'parent_name' => '2 - HACIENDA', 'active' => true],
            (new DependenciaRepository($this->throwawayConnection()))->find('3'),
        );
        $this->assertSame(
            ['accion' => 'crear', 'consecutivo' => '3', 'cabecera' => ['Código|3', 'Nombre|Tesoreria General', 'Pertenece a|HACIENDA', 'Estado|Activo'], 'lineas' => []],
            self::lastAudit($con),
        );
    }

    public function test_an_edit_audits_what_changed(): void
    {
        $con = $this->parameterDatabase();

        (new DependenciaRecorder($con))->update('2', 'HACIENDA', 1, self::auditContext());

        $this->assertSame(['Código|2', 'Pertenece a|NINGUNO → DESPACHO'], self::lastAudit($con)['cabecera']);
    }

    public function test_an_inactive_parent_may_stay_but_not_be_chosen(): void
    {
        $con = $this->parameterDatabase();
        $recorder = new DependenciaRecorder($con);
        $recorder->update('2', 'HACIENDA', 1, self::auditContext());
        $recorder->changeStatus('1', false, self::auditContext());
        $this->assertSame(['Código|1', 'Nombre|DESPACHO', 'Estado|Activo → Inactivo'], self::lastAudit($con)['cabecera']);

        $recorder->update('2', 'RENTAS', 1, self::auditContext());

        $this->assertSame([['code' => 2, 'name' => 'RENTAS']], (new DependenciaRepository($this->throwawayConnection()))->active());
        $this->expectExceptionMessage('no existe o está inactiva');
        $recorder->create('OTRA', 1, self::auditContext());
    }

    public function test_quirk_a_dependency_may_belong_to_itself_and_a_missing_parent_shows_as_none(): void
    {
        $con = $this->parameterDatabase();
        (new DependenciaRecorder($con))->update('1', 'DESPACHO', 1, self::auditContext());
        $con->query('UPDATE planacareas SET codpadrearea = 9 WHERE codarea = 2');
        $repository = new DependenciaRepository($this->throwawayConnection());

        $this->assertSame([
            ['code' => '1', 'name' => 'DESPACHO', 'parent' => '1 - DESPACHO', 'active' => true],
            ['code' => '2', 'name' => 'HACIENDA', 'parent' => '0 - NINGUNO', 'active' => true],
        ], $repository->all());
        $this->assertSame(0, $repository->find('2')['parent']);
        $this->assertNull($repository->find('9'));
    }

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function refused(): array
    {
        return [
            'no name' => [" ' ", 0, 'Falta el nombre.'],
            'repeated name' => ['hacienda', 0, 'Ya existe una dependencia con ese nombre.'],
            'unknown parent' => ['OTRA', 9, 'no existe o está inactiva'],
        ];
    }

    #[DataProvider('refused')]
    public function test_it_refuses(string $name, int $parent, string $message): void
    {
        $con = $this->parameterDatabase();

        $this->expectException(InvalidParametroMipg::class);
        $this->expectExceptionMessage($message);
        (new DependenciaRecorder($con))->create($name, $parent, self::auditContext());
    }
}
