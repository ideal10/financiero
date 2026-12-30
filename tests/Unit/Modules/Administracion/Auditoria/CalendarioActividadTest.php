<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use Modules\Administracion\Auditoria\CalendarioActividad;
use PHPUnit\Framework\TestCase;

final class CalendarioActividadTest extends TestCase
{
    public function test_each_day_has_its_total_and_its_actions(): void
    {
        $this->assertSame([
            '2026-12-27' => ['total' => 1, 'acciones' => ['Anular' => 1]],
            '2026-12-28' => ['total' => 5, 'acciones' => ['Crear' => 3, 'Sin clasificar' => 2]],
        ], CalendarioActividad::of([
            ['dia' => '2026-12-27', 'accion' => 'anular', 'total' => 1],
            ['dia' => '2026-12-28', 'accion' => 'crear', 'total' => 3],
            ['dia' => '2026-12-28', 'accion' => '', 'total' => 2],
        ]));
        $this->assertSame([], CalendarioActividad::of([]));
    }
}
