<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\InvalidLiquidacion;
use Modules\Tesoreria\BienesServicios\Liquidacion;
use Modules\Tesoreria\BienesServicios\LiquidacionLine;
use PHPUnit\Framework\TestCase;

final class LiquidacionTest extends TestCase
{
    public function test_it_reads_what_the_screen_posts(): void
    {
        $settlement = Liquidacion::fromInput($this->input());

        $this->assertSame(['2026-03-10', '2026', '1', '', 'Venta', '900', true], [
            $settlement->date, $settlement->fiscalYear, $settlement->causation, $settlement->costCenter,
            $settlement->concept, $settlement->thirdParty, $settlement->isTaxed,
        ]);
        $this->assertCount(2, $settlement->lines);
        $this->assertSame('06 - ESTAMPILLAS', $settlement->withholdings[0]->name);
        $this->assertSame('06', $settlement->withholdings[0]->code());
        $this->assertSame(300.0, $settlement->netTotal());
    }

    public function test_it_needs_a_date_and_a_line(): void
    {
        foreach ([['fecha' => ''], ['fecha' => '2026-02-30'], ['lineas' => '[]']] as $missing) {
            try {
                Liquidacion::fromInput([...$this->input(), ...$missing]);
                $this->fail('It saved without '.key($missing));
            } catch (InvalidLiquidacion $e) {
                $this->assertSame('Faltan datos para completar el registro', $e->getMessage());
            }
        }
    }

    public function test_the_concept_is_saved_in_ascii_capitals(): void
    {
        $this->assertSame('VENTA DE LICENCIA AñO', Liquidacion::fromInput([...$this->input(), 'concepto' => 'venta de licencia año'])->savedConcept());
    }

    public function test_without_causation_the_concept_says_so(): void
    {
        $settlement = Liquidacion::fromInput([...$this->input(), 'causacion' => '2']);

        $this->assertFalse($settlement->hasCausation());
        $this->assertSame('ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - VENTA', $settlement->savedConcept());
    }

    /**
     * @return array<string, string>
     */
    private function input(): array
    {
        $line = fn (string $value): array => LiquidacionLine::calculate('01', 'SOFTWARE', '01', '', $value, '', '01', '1', false, null)->toArray();

        return [
            'fecha' => '2026-03-10',
            'vigencia' => '2026',
            'causacion' => '1',
            'cc' => '',
            'concepto' => 'Venta',
            'tercero' => '900',
            'gravado' => 'S',
            'lineas' => (string) json_encode([$line('100'), $line('200')]),
            'retenciones' => (string) json_encode([['id' => '6', 'name' => '06 - ESTAMPILLAS', 'percentage' => '2', 'value' => '20']]),
        ];
    }
}
