<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\SeguimientoPdt;

use Modules\Planeacion\SeguimientoPdt\RangoAvance;
use PHPUnit\Framework\TestCase;

final class RangoAvanceTest extends TestCase
{
    public function test_los_limites_de_cada_rango(): void
    {
        $this->assertSame([
            'Sin programación', 'Crítico', 'Crítico', 'Bajo', 'Bajo', 'Medio', 'Medio', 'Satisfactorio', 'Satisfactorio', 'Sobresaliente', 'Sobresaliente',
        ], array_map(static fn (?float $avance): string => RangoAvance::de($avance)->nombre(), [null, 0.0, 0.3999, 0.4, 0.5999, 0.6, 0.6999, 0.7, 0.7999, 0.8, 3.0]));
    }
}
