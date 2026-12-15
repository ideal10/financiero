<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\LegacyNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LegacyNumberTest extends TestCase
{
    /**
     * Values and the number PHP 7.4.33 used for them ($value * 1).
     *
     * @return array<string, array{mixed, int|float}>
     */
    public static function php74Numbers(): array
    {
        return [
            'empty field' => ['', 0],
            'blank' => [' ', 0],
            'text' => ['abc', 0],
            'integer' => ['5', 5],
            'negative' => ['-5', -5],
            'decimal' => ['5.5', 5.5],
            'trailing dot' => ['5.', 5.0],
            'leading dot' => ['.5', 0.5],
            'exponent' => ['1e3', 1000.0],
            'incomplete exponent' => ['1e', 1],
            'leading number' => ['12abc', 12],
            'thousands with dots' => ['1.234.567', 1.234],
            'thousands with commas' => ['1,234.56', 1],
            'currency sign' => ['$ 1.500', 0],
            'surrounding spaces' => [' 12 ', 12],
            'hexadecimal' => ['0x1A', 0],
            'beyond int range' => ['9223372036854775808', 9.2233720368547758E+18],
            'negative zero' => ['-0.', -0.0],
            'null' => [null, 0],
            'true' => [true, 1],
            'false' => [false, 0],
        ];
    }

    #[DataProvider('php74Numbers')]
    public function test_of_gives_the_number_php_74_used(mixed $value, int|float $expected): void
    {
        $this->assertSame($expected, LegacyNumber::of($value));
    }

    public function test_numbers_pass_through(): void
    {
        $this->assertSame(7, LegacyNumber::of(7));
        $this->assertSame(7.25, LegacyNumber::of(7.25));
    }

    public function test_arrays_are_returned_unchanged_so_they_fail_as_on_php_74(): void
    {
        $this->assertSame(['a'], LegacyNumber::of(['a']));
    }

    public function test_divide_gives_php_74_infinity_instead_of_an_error(): void
    {
        $this->assertSame(INF, LegacyNumber::divide('10', ''));
        $this->assertSame(-INF, LegacyNumber::divide(-10, 0));
        $this->assertNan(LegacyNumber::divide('', 0));
    }

    public function test_divide_keeps_the_php_74_result_type(): void
    {
        $this->assertSame(2, LegacyNumber::divide('6', '3'));
        $this->assertSame(2.5, LegacyNumber::divide('5', 2));
        $this->assertSame(0.5, LegacyNumber::divide(1, '2'));
    }

    public function test_is_argument_matches_what_php_74_passed_to_number_format(): void
    {
        $this->assertTrue(LegacyNumber::isArgument('12abc'));
        $this->assertTrue(LegacyNumber::isArgument(' 12 '));
        $this->assertTrue(LegacyNumber::isArgument(null));
        $this->assertTrue(LegacyNumber::isArgument(1.5));
        $this->assertFalse(LegacyNumber::isArgument(''));
        $this->assertFalse(LegacyNumber::isArgument('abc'));
        $this->assertFalse(LegacyNumber::isArgument(['1']));
    }

    public function test_empty_field_compares_like_php_74(): void
    {
        $this->assertFalse(LegacyNumber::of('') != 0);
        $this->assertTrue(LegacyNumber::of('abc') == 0);
        $this->assertFalse(LegacyNumber::of('') > 0);
    }
}
