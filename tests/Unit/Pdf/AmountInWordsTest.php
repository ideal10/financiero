<?php

declare(strict_types=1);

namespace Tests\Unit\Pdf;

use App\Pdf\AmountInWords;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AmountInWordsTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_it_writes_pesos(int $amount, string $words): void
    {
        $this->assertSame($words, AmountInWords::pesos($amount));
    }

    /**
     * @return iterable<array{int, string}>
     */
    public static function amounts(): iterable
    {
        yield [0, 'cero pesos'];
        yield [1, 'un peso'];
        yield [21, 'veintiún pesos'];
        yield [1_031, 'mil treinta y un pesos'];
        yield [19_800_000, 'diecinueve millones ochocientos mil pesos'];
        yield [1_000_000, 'un millón de pesos'];
        yield [21_500_000, 'veintiún millones quinientos mil pesos'];
        yield [2_000_000_000, 'dos mil millones de pesos'];
    }
}
