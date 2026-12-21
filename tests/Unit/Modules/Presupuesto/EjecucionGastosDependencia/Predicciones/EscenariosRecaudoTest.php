<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\EscenariosRecaudo;
use PHPUnit\Framework\TestCase;

final class EscenariosRecaudoTest extends TestCase
{
    /**
     * El ICLD 1.2.1.0.00 entra por su recaudo, pero sus compromisos no se restan, como en la legacy.
     */
    public function test_los_escenarios_de_las_fuentes_del_sgp_y_el_icld(): void
    {
        $recaudos = [
            ['mes' => '2026-01', 'fuente' => '1.2.4.1', 'recaudo' => 600.0],
            ['mes' => '2026-02', 'fuente' => '1.2.4.1', 'recaudo' => 400.0],
            ['mes' => '2026-01', 'fuente' => '1.2.1.0.00', 'recaudo' => 500.0],
            ['mes' => '2026-01', 'fuente' => '1.2.1', 'recaudo' => 999.0],
        ];
        $compromisos = ['1.2.4.1' => ['2026-01' => 300.0, '2026-02' => 100.0], '1.2.1.0.00' => ['2026-01' => 200.0], '1.2.4.9' => ['2026-01' => 50.0]];

        $escenarios = EscenariosRecaudo::calcular($recaudos, $compromisos);

        $this->assertEqualsWithDelta([
            ['codigo' => '1.2.4.1', 'recaudo_actual' => 1000.0, 'compromisos_actuales' => 400.0, 'balance_actual' => 600.0, 'reduccion_5' => 550.0, 'reduccion_10' => 500.0, 'reduccion_15' => 450.0],
            ['codigo' => '1.2.1.0.00', 'recaudo_actual' => 500.0, 'compromisos_actuales' => 0.0, 'balance_actual' => 500.0, 'reduccion_5' => 475.0, 'reduccion_10' => 450.0, 'reduccion_15' => 425.0],
            ['codigo' => '1.2.4.9', 'recaudo_actual' => 0.0, 'compromisos_actuales' => 50.0, 'balance_actual' => -50.0, 'reduccion_5' => -50.0, 'reduccion_10' => -50.0, 'reduccion_15' => -50.0],
        ], $escenarios['reduccion'], 0.001);
        $this->assertEqualsWithDelta([650.0, 700.0, 750.0], [$escenarios['aumento'][0]['aumento_5'], $escenarios['aumento'][0]['aumento_10'], $escenarios['aumento'][0]['aumento_15']], 0.001);
        $this->assertSame(600.0, $escenarios['aumento'][0]['balance_actual']);
    }
}
