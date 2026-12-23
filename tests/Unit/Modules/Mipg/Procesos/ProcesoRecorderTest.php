<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Procesos;

use App\Query;
use Modules\Mipg\InvalidParametroMipg;
use Modules\Mipg\Procesos\ProcesoConflict;
use Modules\Mipg\Procesos\ProcesoForm;
use Modules\Mipg\Procesos\ProcesoRecorder;
use Modules\Mipg\Procesos\ProcesoRepository;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProcesoRecorderTest extends TestCase
{
    use ProcesoTables;

    public function test_every_process_and_the_documents_without_one_are_read(): void
    {
        $repository = new ProcesoRepository($this->processDatabase());

        $this->assertSame(array_map(static fn (array $copy): array => [...$copy, 'ams_id' => null], self::copies()), $repository->all());
        $this->assertSame([['process' => '9', 'documents' => 2]], $repository->orphanDocuments());
    }

    public function test_the_processes_are_of_this_application_until_they_are_handed_over(): void
    {
        $con = $this->processDatabase(isMigrated: false);
        $repository = new ProcesoRepository($con);
        $this->assertFalse($repository->isHandedOver());

        $con->query('ALTER TABLE calprocesos ADD COLUMN ams_id CHAR(26) CHARACTER SET ascii NULL DEFAULT NULL');
        $this->assertFalse($repository->isHandedOver());

        (new ProcesoRecorder($con))->handOver(self::copies(), self::auditContext());
        $this->assertTrue($repository->isHandedOver());
    }

    public function test_handing_over_keeps_the_processes_and_repeating_it_changes_nothing(): void
    {
        $con = $this->processDatabase();
        $recorder = new ProcesoRecorder($con);

        $this->assertSame(3, $recorder->handOver(self::copies(), self::auditContext()));
        $this->assertSame(self::copies(), (new ProcesoRepository($con))->all());
        $this->assertSame(['Cambio|Los procesos se administran en AMS', 'Procesos entregados|3'], self::lastAudit($con)['cabecera']);
        $this->assertSame('1|PLANEACIÓN|PLA', self::lastAudit($con)['lineas'][0]);

        $this->assertSame(0, $recorder->handOver(self::copies(), self::auditContext()));
        $this->assertSame(1, self::auditCount($con));
    }

    public function test_nothing_is_handed_over_when_a_process_is_missing_or_different(): void
    {
        $con = $this->processDatabase();
        $changed = self::copies();
        $changed[2]['name'] = 'OTRO';
        $repeated = self::copies();
        $repeated[1]['id'] = 1;

        foreach ([array_slice(self::copies(), 0, 2), $changed, $repeated] as $copies) {
            try {
                (new ProcesoRecorder($con))->handOver($copies, self::auditContext());
                $this->fail('It was handed over.');
            } catch (ProcesoConflict) {
                $this->assertFalse((new ProcesoRepository($con))->isHandedOver());
            }
        }
        $this->assertSame(0, self::auditCount($con));
    }

    public function test_a_new_process_does_not_take_the_id_of_the_documents_without_one(): void
    {
        $con = $this->handedOverDatabase();

        $this->assertSame(['id' => 10, 'created' => true], $this->save($con, self::process()));
        $this->assertSame(
            ['accion' => 'crear', 'consecutivo' => '10', 'cabecera' => ['Código|10', 'Nombre|CONTROL INTERNO', 'Clasificación|PROCESOS ESTRATEGICOS', 'Prefijo|CIN', 'Estado|Activo'], 'lineas' => []],
            self::lastAudit($con),
        );

        $audits = self::auditCount($con);
        $this->assertSame(['id' => 10, 'created' => false], $this->save($con, self::process()));
        $this->assertSame($audits, self::auditCount($con));
    }

    public function test_an_edit_keeps_the_id_and_audits_what_changed(): void
    {
        $con = $this->handedOverDatabase();

        $this->assertSame(['id' => 1, 'created' => false], $this->save($con, self::process(['ams_id' => self::AMS_1, 'name' => ' PLANEACIÓN  Y GESTIÓN ', 'prefix' => 'pyg', 'is_active' => false])));
        $this->assertSame(
            ['id' => 1, 'name' => 'PLANEACIÓN Y GESTIÓN', 'classification' => '1', 'prefix' => 'PYG', 'is_active' => false, 'ams_id' => self::AMS_1],
            (new ProcesoRepository($con))->all()[0],
        );
        $this->assertSame(['Código|1', 'Nombre|PLANEACIÓN → PLANEACIÓN Y GESTIÓN', 'Prefijo|PLA → PYG', 'Estado|Activo → Inactivo'], self::lastAudit($con)['cabecera']);
        $this->assertSame('1', Query::select($con, "SELECT proceso FROM calgestiondoc WHERE codigospid = 'PLA-50001-PR-001'")[0]['proceso']);
    }

    public function test_nothing_is_saved_before_handing_over_nor_with_a_repeated_prefix(): void
    {
        $con = $this->processDatabase();
        $this->assertRefused($con, self::process(), 'Primero hay que traer los procesos de Ideal 10 a AMS.');

        (new ProcesoRecorder($con))->handOver(self::copies(), self::auditContext());
        $this->assertRefused($con, self::process(['prefix' => 'arc']), 'El prefijo ARC ya es del proceso ARCHIVO.');
        $this->assertCount(3, (new ProcesoRepository($con))->all());
    }

    public function test_the_first_process_of_an_entity_without_any_is_saved(): void
    {
        $con = $this->processDatabase();
        $con->query('DELETE FROM calprocesos');

        $this->assertSame(0, (new ProcesoRecorder($con))->handOver([], self::auditContext()));
        $this->assertSame(['id' => 10, 'created' => true], $this->save($con, self::process()));
    }

    public function test_a_long_prefix_is_kept_but_not_given(): void
    {
        $con = $this->handedOverDatabase();
        $con->query("UPDATE calprocesos SET prefijo = 'PLANE' WHERE id = 1");

        $this->assertSame(1, $this->save($con, self::process(['ams_id' => self::AMS_1, 'prefix' => 'PLANE']))['id']);
        $this->expectException(InvalidParametroMipg::class);
        $this->save($con, self::process(['prefix' => 'LARGO']));
    }

    public function test_no_process_is_created_after_the_last_id_the_documents_take(): void
    {
        $con = $this->handedOverDatabase();
        $con->query("INSERT INTO calgestiondoc VALUES (1, '999', 'X')");

        $this->expectException(InvalidParametroMipg::class);
        $this->save($con, self::process());
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidProcesses(): array
    {
        return [
            'no AMS id' => [['ams_id' => ''], 'Falta el identificador del proceso en AMS.'],
            'no name' => [['name' => ' '], 'Falta el nombre.'],
            'long name' => [['name' => str_repeat('A', 101)], 'El nombre no puede tener más de 100 caracteres.'],
            'name latin1 cannot keep' => [['name' => 'PROCESO ✓'], 'El nombre tiene caracteres que Ideal 10 no puede guardar.'],
            'unknown classification' => [['classification' => '7'], 'La clasificación no existe.'],
            'prefix with a hyphen' => [['prefix' => 'A-B'], 'El prefijo solo lleva letras y números.'],
            'no status' => [['is_active' => null], 'Falta el estado.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalidProcesses')]
    public function test_an_invalid_process_is_refused(array $changes, string $message): void
    {
        $this->expectExceptionObject(new InvalidParametroMipg($message));

        ProcesoForm::fromInput(self::process($changes));
    }

    public function test_the_audit_is_kept_under_the_processes_option(): void
    {
        $con = $this->processDatabase();

        $context = ProcesoRecorder::auditContext($con, 7, '10.0.0.1', '2026-12-23 08:00:00');
        $this->assertSame([13, 1961, 7], [$context->moduleId, $context->optionId, $context->userId]);
    }

    private function handedOverDatabase(): mysqli
    {
        $con = $this->processDatabase();
        (new ProcesoRecorder($con))->handOver(self::copies(), self::auditContext());

        return $con;
    }

    /**
     * @param  array<string, mixed>  $process
     * @return array{id: int, created: bool}
     */
    private function save(mysqli $con, array $process): array
    {
        return (new ProcesoRecorder($con))->save(ProcesoForm::fromInput($process), self::auditContext());
    }

    /**
     * @param  array<string, mixed>  $process
     */
    private function assertRefused(mysqli $con, array $process, string $message): void
    {
        try {
            $this->save($con, $process);
            $this->fail('It was saved.');
        } catch (ProcesoConflict $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
