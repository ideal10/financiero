<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\LegacyRound;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LegacyRoundTest extends TestCase
{
    /**
     * Values and results taken from PHP 7.4.33's round(); the first group is
     * where PHP 8.5's round() gives a different result.
     *
     * @return array<string, array{float, int, float}>
     */
    public static function php74Results(): array
    {
        return [
            'ICA total with float noise under 199500' => [199499.99999999994, -3, 200000.0],
            'ICA total under 865500' => [865499.9999999995, -3, 866000.0],
            'large amount under a half thousand' => [911800499.9999999, -3, 911801000.0],
            'negative amount under a half thousand' => [-2499.9999999999995, -3, -3000.0],
            'two decimals under a half cent' => [71969.50499999999, 2, 71969.51],
            'three decimals' => [4.9014999999999995, 3, 4.902],
            'whole number under a half' => [4415206.499999999, 0, 4415207.0],
            'exact half thousand' => [2500.0, -3, 3000.0],
            'below a half thousand' => [9128.495, -3, 9000.0],
            'below a half' => [85751.495, 0, 85751.0],
            'exact half' => [72293.5, 0, 72294.0],
            'negative half' => [-0.5, 0, -1.0],
            'decimal half cent' => [1.955, 2, 1.96],
            'more places than the value has' => [65671.495, 3, 65671.495],
            'decimals asked of a whole amount' => [422322500.0, 2, 422322500.0],
            'beyond float precision' => [1e20, -3, 1e20],
            'zero' => [0.0, -3, 0.0],
        ];
    }

    #[DataProvider('php74Results')]
    public function test_half_up_gives_the_php_74_result(float $value, int $places, float $expected): void
    {
        $this->assertSame($expected, LegacyRound::halfUp($value, $places));
    }

    public function test_places_default_to_a_whole_number(): void
    {
        $this->assertSame(3.0, LegacyRound::halfUp(2.5));
    }

    public function test_infinity_and_nan_pass_through(): void
    {
        $this->assertSame(INF, LegacyRound::halfUp(INF, -3));
        $this->assertNan(LegacyRound::halfUp(NAN, -3));
    }
}
