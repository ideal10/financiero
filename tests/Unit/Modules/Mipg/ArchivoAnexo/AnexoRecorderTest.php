<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\ArchivoAnexo;

use Modules\Mipg\ArchivoAnexo\AnexoRecorder;
use Modules\Mipg\ArchivoAnexo\AnexoRepository;
use Modules\Mipg\InvalidParametroMipg;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Mipg\ParametroTables;

final class AnexoRecorderTest extends TestCase
{
    use ParametroTables;

    public function test_a_row_without_status_is_not_listed(): void
    {
        $this->parameterDatabase();
        $repository = new AnexoRepository($this->throwawayConnection());

        $this->assertSame([
            ['code' => '1', 'name' => 'RUT', 'active' => true],
            ['code' => '2', 'name' => 'CONTRATO', 'active' => false],
        ], $repository->all());
        $this->assertNull($repository->find('3'));
    }

    public function test_quirk_the_name_is_saved_as_typed_and_may_repeat(): void
    {
        $con = $this->parameterDatabase();
        $recorder = new AnexoRecorder($con);

        $this->assertSame('4', $recorder->create(" Póliza d'cumplimiento ", false, self::auditContext()));
        $this->assertSame('5', $recorder->create('RUT', true, self::auditContext()));

        $this->assertSame(['code' => '4', 'name' => "Póliza d'cumplimiento", 'active' => false], (new AnexoRepository($this->throwawayConnection()))->find('4'));
        $this->assertSame(['accion' => 'crear', 'consecutivo' => '5', 'cabecera' => ['Código|5', 'Nombre|RUT', 'Estado|Activo'], 'lineas' => []], self::lastAudit($con));
    }

    public function test_an_edit_audits_what_changed(): void
    {
        $con = $this->parameterDatabase();

        (new AnexoRecorder($con))->update('2', 'CONTRATO', true, self::auditContext());

        $this->assertSame(['Código|2', 'Estado|Inactivo → Activo'], self::lastAudit($con)['cabecera']);
    }

    public function test_the_switch_changes_the_status_and_is_audited(): void
    {
        $con = $this->parameterDatabase();

        (new AnexoRecorder($con))->changeStatus('1', false, self::auditContext());

        $this->assertFalse((new AnexoRepository($this->throwawayConnection()))->find('1')['active']);
        $this->assertSame(['Código|1', 'Nombre|RUT', 'Estado|Activo → Inactivo'], self::lastAudit($con)['cabecera']);
    }

    public function test_an_empty_or_too_long_name_or_a_missing_record_saves_nothing(): void
    {
        $con = $this->parameterDatabase();
        $recorder = new AnexoRecorder($con);
        foreach ([
            fn () => $recorder->create('  ', true, self::auditContext()),
            fn () => $recorder->create(str_repeat('ñ', 101), true, self::auditContext()),
            fn () => $recorder->update('99', 'OTRO', true, self::auditContext()),
            fn () => $recorder->changeStatus('99', true, self::auditContext()),
        ] as $write) {
            try {
                $write();
                $this->fail('It was saved.');
            } catch (InvalidParametroMipg $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }

        $this->assertSame(0, self::auditCount($con));
    }
}
