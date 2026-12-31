<?php

declare(strict_types=1);

namespace Tests\Unit\Money;

use App\Money\Cents;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CentsTest extends TestCase
{
    /**
     * @return array<string, array{string, int, string}>
     */
    public static function amounts(): array
    {
        return [
            'whole pesos' => ['665000', 66500000, '665000'],
            'two zero decimals' => ['665000.00', 66500000, '665000'],
            'one decimal' => ['12.5', 1250, '12.50'],
            'a single cent' => ['0.01', 1, '0.01'],
            'cents under ten' => ['7.05', 705, '7.05'],
            'negative' => ['-195000.30', -19500030, '-195000.30'],
            'a negative under a peso' => ['-0.5', -50, '-0.50'],
            'zero' => ['0', 0, '0'],
            'negative zero' => ['-0.00', 0, '0'],
            'the largest' => ['90071992547409.92', 9007199254740992, '90071992547409.92'],
        ];
    }

    #[DataProvider('amounts')]
    public function test_an_amount_is_read_and_written_exactly(string $text, int $cents, string $written): void
    {
        $this->assertSame($cents, Cents::fromString($text));
        $this->assertSame($written, Cents::toString($cents));
        $this->assertSame($cents, Cents::fromString($written));
        $this->assertSame($cents, Cents::nearest($text));
    }

    #[DataProvider('notAmounts')]
    public function test_what_is_not_an_amount_is_refused(string $text): void
    {
        $this->expectException(InvalidArgumentException::class);

        Cents::fromString($text);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notAmounts(): array
    {
        return [
            'empty' => [''], 'text' => ['mil'], 'thousands separator' => ['1,000'], 'exponent' => ['1e3'], 'space' => [' 1'], 'line break' => ["1\n"],
            'plus' => ['+1'], 'no digits after the point' => ['1.'], 'no digits before it' => ['.5'], 'a fraction of a cent' => ['0.001'],
            'more than a DOUBLE holds' => ['90071992547409.93'],
        ];
    }

    public function test_a_computed_number_goes_to_its_nearest_cent(): void
    {
        $this->assertSame(66500000, Cents::nearest(665000.0000000001));
        $this->assertSame(66500000, Cents::nearest('665000.0000000001'));
        $this->assertSame(30, Cents::nearest(0.1 + 0.2));
        $this->assertSame(101, Cents::nearest(1.005), 'As round(1.005, 2), though 1.005 * 100 is 100.49999999999999.');
        $this->assertSame(-101, Cents::nearest(-1.005));
        $this->assertSame(500, Cents::nearest(5));
        foreach (['infinite' => INF, 'not a number' => NAN, 'too large' => 1.0e17, 'too large an int' => PHP_INT_MAX, 'text' => 'mil', 'empty' => ''] as $case => $number) {
            try {
                Cents::nearest($number);
                $this->fail("Taken as an amount: {$case}.");
            } catch (InvalidArgumentException) {
            }
        }
    }

    public function test_a_sum_is_exact_and_never_turns_into_a_float(): void
    {
        $this->assertSame(0, Cents::sum([]));
        $this->assertSame(100, Cents::sum(array_fill(0, 10, Cents::fromString('0.1'))));

        $this->expectException(InvalidArgumentException::class);
        Cents::sum([PHP_INT_MAX, 1]);
    }
}
