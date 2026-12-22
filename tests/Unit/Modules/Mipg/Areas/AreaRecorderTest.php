<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Areas;

use Modules\Mipg\Areas\AreaRecorder;
use Modules\Mipg\Areas\AreaRepository;
use Modules\Mipg\InvalidParametroMipg;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Mipg\ParametroTables;

final class AreaRecorderTest extends TestCase
{
    use ParametroTables;

    /**
     * @return array<string, string>
     */
    private function names(): array
    {
        $names = [];
        foreach ((new AreaRepository($this->throwawayConnection()))->all() as $area) {
            $names['c'.$area['code']] = $area['name'].($area['active'] ? '' : ' (inactiva)');
        }

        return $names;
    }

    public function test_a_new_area_follows_the_highest_code_with_two_digits_and_a_clean_name(): void
    {
        $con = $this->parameterDatabase();

        $this->assertSame('03', (new AreaRecorder($con))->create("  secretaría de  gobierno' ", self::auditContext()));

        $this->assertSame(['c01' => 'GERENCIA PUBLICA', 'c02' => 'HACIENDA', 'c03' => 'Secretaria De Gobierno', 'c1' => 'PRACTICANTE'], $this->names());
        $this->assertSame(['Código|03', 'Nombre|Secretaria De Gobierno', 'Estado|Activo'], self::lastAudit($con)['cabecera']);
    }

    public function test_changing_area_1_leaves_area_01_alone(): void
    {
        $con = $this->parameterDatabase();
        $recorder = new AreaRecorder($con);

        $recorder->update('1', 'APRENDIZ', self::auditContext());
        $this->assertSame(['Código|1', 'Nombre|PRACTICANTE → APRENDIZ'], self::lastAudit($con)['cabecera']);
        $recorder->changeStatus('01', false, self::auditContext());

        $this->assertSame(['c01' => 'GERENCIA PUBLICA (inactiva)', 'c02' => 'HACIENDA', 'c1' => 'APRENDIZ'], $this->names());
        $this->assertSame('APRENDIZ', (new AreaRepository($this->throwawayConnection()))->find('1')['name']);
    }

    public function test_the_name_cannot_repeat_but_an_area_keeps_its_own(): void
    {
        $con = $this->parameterDatabase();
        $recorder = new AreaRecorder($con);
        $recorder->update('02', 'HACIENDA', self::auditContext());

        $this->expectException(InvalidParametroMipg::class);
        $this->expectExceptionMessage('Ya existe un área con ese nombre.');
        $recorder->create('Hacienda', self::auditContext());
    }

    public function test_after_code_99_there_are_no_more(): void
    {
        $con = $this->parameterDatabase();
        $con->query("INSERT INTO admareas VALUES ('99', 'ULTIMA', 'S')");

        $this->expectExceptionMessage('No hay más códigos de área');
        (new AreaRecorder($con))->create('OTRA', self::auditContext());
    }
}
