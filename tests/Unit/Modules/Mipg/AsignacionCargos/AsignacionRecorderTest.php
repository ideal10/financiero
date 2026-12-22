<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AsignacionCargos;

use Modules\Mipg\AsignacionCargos\AsignacionRecorder;
use Modules\Mipg\AsignacionCargos\AsignacionRepository;
use Modules\Mipg\InvalidParametroMipg;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Mipg\ParametroTables;

final class AsignacionRecorderTest extends TestCase
{
    use ParametroTables;

    public function test_a_new_assignment_is_saved_and_audited(): void
    {
        $con = $this->parameterDatabase();

        $this->assertSame('2', (new AsignacionRecorder($con))->create('200', '2', self::auditContext()));

        $this->assertSame(
            ['code' => '2', 'position' => '2', 'position_name' => 'Tesorero', 'dependency' => 'HACIENDA', 'document' => '200', 'employee' => 'LUIS DIAZ', 'active' => true],
            (new AsignacionRepository($this->throwawayConnection()))->find('2'),
        );
        $this->assertSame(['Código|2', 'Documento|200', 'Funcionario|LUIS DIAZ', 'Cargo|2 - Tesorero', 'Estado|Activo'], self::lastAudit($con)['cabecera']);
    }

    public function test_an_edit_audits_what_changed_and_saving_it_unchanged_is_accepted(): void
    {
        $con = $this->parameterDatabase();
        $recorder = new AsignacionRecorder($con);

        $recorder->update('1', '100', '2', self::auditContext());
        $this->assertSame(['Código|1', 'Cargo|1 - Alcalde → 2 - Tesorero'], self::lastAudit($con)['cabecera']);

        $recorder->update('1', '100', '2', self::auditContext());
        $this->assertSame(['Código|1', 'Cambios|Ninguno'], self::lastAudit($con)['cabecera']);
    }

    public function test_who_holds_the_position_may_stay_after_leaving_the_employees(): void
    {
        $con = $this->parameterDatabase();
        $con->query("UPDATE terceros SET empleado = '0', estado = 'N' WHERE cedulanit = '100'");

        (new AsignacionRecorder($con))->update('1', '100', '2', self::auditContext());

        $this->assertSame('2', (new AsignacionRepository($this->throwawayConnection()))->find('1')['position']);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function refused(): array
    {
        return [
            'no employee' => ['', '2', 'Falta el funcionario.'],
            'not an employee' => ['300', '2', 'no es un funcionario activo'],
            'unknown third party' => ['999', '2', 'no es un funcionario activo'],
            'no position' => ['200', '0', 'Falta el cargo.'],
            'unknown position' => ['200', '9', 'El cargo no existe.'],
            'repeated' => ['100', '1', 'ya tiene asignado ese cargo'],
        ];
    }

    #[DataProvider('refused')]
    public function test_it_refuses(string $document, string $position, string $message): void
    {
        $con = $this->parameterDatabase();

        $this->expectException(InvalidParametroMipg::class);
        $this->expectExceptionMessage($message);
        (new AsignacionRecorder($con))->create($document, $position, self::auditContext());
    }

    public function test_quirk_an_inactive_assignment_still_counts_as_repeated(): void
    {
        $con = $this->parameterDatabase();
        $recorder = new AsignacionRecorder($con);
        $recorder->changeStatus('1', false, self::auditContext());
        $this->assertSame('Estado|Activo → Inactivo', self::lastAudit($con)['cabecera'][4]);

        $this->expectExceptionMessage('ya tiene asignado ese cargo');
        $recorder->create('100', '1', self::auditContext());
    }

    public function test_an_assignment_whose_position_and_person_are_gone_is_listed_without_names(): void
    {
        $con = $this->parameterDatabase();
        $con->query("INSERT INTO planestructura_terceros VALUES (2, '9', '999', 'N')");
        $repository = new AsignacionRepository($this->throwawayConnection());

        $this->assertSame(['code' => '2', 'position' => '9', 'position_name' => '', 'dependency' => '', 'document' => '999', 'employee' => '', 'active' => false], $repository->all()[1]);
        $this->assertSame(['100', '200'], array_column($repository->employees(), 'document'));
    }
}
