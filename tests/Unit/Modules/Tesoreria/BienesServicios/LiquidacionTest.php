<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\Liquidacion;
use Modules\Tesoreria\BienesServicios\LiquidacionLine;
use PHPUnit\Framework\TestCase;

final class LiquidacionTest extends TestCase
{
    public function test_its_value_is_the_sum_of_the_net_values(): void
    {
        $this->assertSame(300.0, $this->settlement()->netTotal());
    }

    public function test_the_concept_is_saved_in_ascii_capitals(): void
    {
        $this->assertSame('VENTA DE LICENCIA AñO', $this->settlement('venta de licencia año')->savedConcept());
    }

    public function test_without_causation_the_concept_says_so(): void
    {
        $settlement = $this->settlement('Venta', '2');

        $this->assertFalse($settlement->hasCausation());
        $this->assertSame('ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - VENTA', $settlement->savedConcept());
    }

    private function settlement(string $concept = 'Venta', string $causation = '1'): Liquidacion
    {
        $line = static fn (string $value): LiquidacionLine => LiquidacionLine::calculate('01', 'SOFTWARE', '01', '', $value, '', '01', '1', false, null);

        return new Liquidacion('2026-03-10', '2026', $causation, '01', $concept, '900', [$line('100'), $line('200')], []);
    }
}
