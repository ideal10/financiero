<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use Modules\Administracion\Auditoria\Desglose;
use Modules\Administracion\Auditoria\ResumenAuditoria;
use PHPUnit\Framework\TestCase;

final class ResumenAuditoriaTest extends TestCase
{
    public function test_the_first_group_stands_out_with_its_share(): void
    {
        $summary = new ResumenAuditoria(3, 2, Desglose::Modulo, [['nombre' => 'Tesoreria', 'total' => 2], ['nombre' => 'Almacén', 'total' => 1]]);

        $this->assertSame([
            'total' => 3,
            'usuarios' => 2,
            'destacado' => ['tipo' => 'modulo', 'nombre' => 'Tesoreria', 'total' => 2, 'porcentaje' => 66.7, 'empatados' => 0],
        ], $summary->toArray());
    }

    public function test_a_tie_says_with_how_many(): void
    {
        $groups = [['nombre' => 'A', 'total' => 2], ['nombre' => 'B', 'total' => 2], ['nombre' => 'C', 'total' => 2], ['nombre' => 'D', 'total' => 1]];

        $this->assertSame(2, (new ResumenAuditoria(7, 1, Desglose::Funcion, $groups))->toArray()['destacado']['empatados']);
    }

    public function test_without_records_nothing_stands_out(): void
    {
        $this->assertSame(
            ['tipo' => 'accion', 'nombre' => '', 'total' => 0, 'porcentaje' => 0.0, 'empatados' => 0],
            (new ResumenAuditoria(0, 0, Desglose::Accion, []))->toArray()['destacado'],
        );
    }

    public function test_with_everything_filtered_there_is_no_third_card(): void
    {
        $this->assertNull((new ResumenAuditoria(5, 1, null, []))->toArray()['destacado']);
    }
}
