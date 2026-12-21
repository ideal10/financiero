<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresos;

use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;
use PHPUnit\Framework\TestCase;

/**
 * Las columnas de una fila de la ejecución de ingresos.
 */
final class ValoresIngresosTest extends TestCase
{
    public function test_calcula_el_definitivo_el_saldo_y_el_porcentaje(): void
    {
        $valores = ValoresIngresos::de('inicial', 1000)->mas(ValoresIngresos::de('adicion', 200))
            ->mas(ValoresIngresos::de('reduccion', 50))->mas(ValoresIngresos::de('recaudo', 383.3333));

        $this->assertSame(
            ['inicial' => 1000.0, 'adicion' => 200.0, 'reduccion' => 50.0, 'definitivo' => 1150.0, 'recaudo' => 383.33, 'saldo' => 766.67, 'porcentaje' => 33.33],
            $valores->completos(),
        );
    }

    /**
     * Diferencia deliberada: la legacy mostraba el recaudo por cien cuando no había definitivo.
     */
    public function test_sin_definitivo_el_porcentaje_es_cero(): void
    {
        $this->assertSame(0.0, ValoresIngresos::de('recaudo', 1596100)->porcentaje());
    }

    /**
     * Regla de la legacy: la fila sale con definitivo, recaudo, inicial o
     * adición mayor que cero; un rubro con solo una reducción no sale.
     */
    public function test_se_muestra_como_en_la_legacy(): void
    {
        $this->assertTrue(ValoresIngresos::de('recaudo', 1)->seMuestra());
        $this->assertTrue(ValoresIngresos::de('adicion', 1)->seMuestra());
        $this->assertTrue((new ValoresIngresos(inicial: 10, reduccion: 10))->seMuestra(), 'Con inicial aunque el definitivo sea cero.');
        $this->assertFalse(ValoresIngresos::de('reduccion', 20)->seMuestra());
        $this->assertFalse(ValoresIngresos::de('recaudo', -5)->seMuestra(), 'Un recaudo negativo solo no se muestra.');
        $this->assertFalse((new ValoresIngresos())->seMuestra());
    }
}
