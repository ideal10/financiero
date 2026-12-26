<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CierreCaja;

use Modules\Tesoreria\CierreCaja\DesgloseRecibo;
use PHPUnit\Framework\TestCase;

final class DesgloseReciboTest extends TestCase
{
    public function test_what_the_settlement_does_not_explain_goes_apart(): void
    {
        $this->assertSame(['01-01' => 1000.0, '01-OTR' => 2500.0], self::values(DesgloseRecibo::propertyTax(3500.0, ['predial' => 1000])));
        $this->assertSame(['01-OTR' => 3500.0], self::values(DesgloseRecibo::propertyTax(3500.0, null)));
    }

    public function test_an_instalment_is_split_in_proportion(): void
    {
        $lines = DesgloseRecibo::industryAndCommerce(500.0, ['industria' => 800, 'avisos' => 120, 'bomberil' => 80]);

        $this->assertSame(['02-04' => 400.0, '02-05' => 60.0, '02-06' => 40.0], self::values($lines));
    }

    public function test_the_rounding_left_over_goes_to_the_largest_line(): void
    {
        $this->assertSame(['A' => 34.0, 'B' => 33.0, 'C' => 33.0], self::values(DesgloseRecibo::own(100.0, [['a', 'A', 100.0], ['b', 'B', 100.0], ['c', 'C', 100.0]])));
    }

    public function test_a_receipt_with_cents_keeps_them(): void
    {
        $this->assertSame(['15' => 10.25], self::values(DesgloseRecibo::own(10.25, [['15', 'CERTIFICADO', 10.25]])));
    }

    public function test_the_name_fits_its_column(): void
    {
        $this->assertSame(100, mb_strlen(DesgloseRecibo::own(1.0, [['15', str_repeat('Ñ', 180), 1.0]])[0]['name']));
    }

    /**
     * @param  list<array{code: string, name: string, value: float}>  $lines
     * @return array<array-key, float>
     */
    private static function values(array $lines): array
    {
        return array_column($lines, 'value', 'code');
    }
}
