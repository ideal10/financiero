<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\LiquidacionLine;
use PHPUnit\Framework\TestCase;

final class LiquidacionLineTest extends TestCase
{
    public function test_a_taxed_income_takes_the_vat_out_of_the_value_typed(): void
    {
        $line = $this->line('111,111', true, ['percentage' => '19', 'name' => 'IVA GENERADO DEL 19%']);

        $this->assertSame(17740.41, $line->vatValue);
        $this->assertEqualsWithDelta(93370.59, $line->netValue, 0.000001);
        $this->assertSame(111111.0, $line->totalValue);
        $this->assertSame([19.0, 'IVA GENERADO DEL 19%'], [$line->vatPercentage, $line->vatName]);
    }

    public function test_an_untaxed_income_has_no_vat(): void
    {
        $line = $this->line('5000', false, ['percentage' => '19', 'name' => 'IVA']);

        $this->assertSame([0.0, 5000.0, 5000.0, 0.0, ''], [$line->vatValue, $line->netValue, $line->totalValue, $line->vatPercentage, $line->vatName]);
    }

    public function test_a_taxed_income_without_vat_concept_has_no_vat(): void
    {
        $line = $this->line('5000', true, null);

        $this->assertSame([0.0, 5000.0], [$line->vatValue, $line->netValue]);
    }

    public function test_it_travels_through_the_screen_unchanged(): void
    {
        $line = $this->line('111111', true, ['percentage' => '19', 'name' => 'IVA']);

        $this->assertEquals($line, LiquidacionLine::fromInput(json_decode((string) json_encode($line->toArray()), true)));
    }

    /**
     * @param  array{percentage: string, name: string}|null  $vatConcept
     */
    private function line(string $value, bool $isTaxed, ?array $vatConcept): LiquidacionLine
    {
        return LiquidacionLine::calculate('02', 'LICENCIA', '01', '1.2.1.0.00', $value, '01', '03', '1', $isTaxed, $vatConcept);
    }
}
