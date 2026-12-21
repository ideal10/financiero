<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use PHPUnit\Framework\TestCase;

final class MesesEjecucionTest extends TestCase
{
    public function test_el_primer_y_el_ultimo_mes_se_recortan_al_rango(): void
    {
        $this->assertSame([
            ['mes' => '2025-11', 'nombre' => 'Noviembre', 'fecha_inicial' => '2025-11-15', 'fecha_final' => '2025-11-30'],
            ['mes' => '2025-12', 'nombre' => 'Diciembre', 'fecha_inicial' => '2025-12-01', 'fecha_final' => '2025-12-31'],
            ['mes' => '2026-01', 'nombre' => 'Enero', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-10'],
        ], MesesEjecucion::entre('2025-11-15', '2026-01-10'));
    }

    public function test_un_rango_dentro_de_un_mes_y_el_31_de_enero(): void
    {
        $this->assertSame([['mes' => '2025-02', 'nombre' => 'Febrero', 'fecha_inicial' => '2025-02-03', 'fecha_final' => '2025-02-05']], MesesEjecucion::entre('2025-02-03', '2025-02-05'));
        $this->assertSame(['2025-01', '2025-02', '2025-03'], array_column(MesesEjecucion::entre('2025-01-31', '2025-03-01'), 'mes'));
    }
}
