<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CatalogoCuentas;

use Modules\Contabilidad\CatalogoCuentas\AccountLevels;
use Modules\Contabilidad\CatalogoCuentas\InvalidAccountLevels;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AccountLevelsTest extends TestCase
{
    public function test_it_numbers_the_levels_and_adds_up_their_positions(): void
    {
        $levels = AccountLevels::fromDigits([1, 1, 2, 2, 3]);

        $this->assertSame([
            ['level' => 1, 'digits' => 1, 'positions' => 1],
            ['level' => 2, 'digits' => 1, 'positions' => 2],
            ['level' => 3, 'digits' => 2, 'positions' => 4],
            ['level' => 4, 'digits' => 2, 'positions' => 6],
            ['level' => 5, 'digits' => 3, 'positions' => 9],
        ], $levels->toArray());
        $this->assertTrue($levels->levels[0]->isActive);
    }

    public function test_it_reads_the_digits_the_screen_posts(): void
    {
        $levels = AccountLevels::fromInput(['niveles' => '[1, "1", " 2 "]']);

        $this->assertSame([1, 2, 4], array_column($levels->toArray(), 'positions'));
    }

    public function test_it_needs_a_level(): void
    {
        $this->expectException(InvalidAccountLevels::class);
        $this->expectExceptionMessage('Agregue al menos un nivel.');

        AccountLevels::fromInput(['niveles' => '[]']);
    }

    public function test_a_level_without_digits_is_refused(): void
    {
        $this->expectException(InvalidAccountLevels::class);
        $this->expectExceptionMessage('El nivel 2 debe tener al menos un dígito.');

        AccountLevels::fromDigits([1, 0, 2]);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function badInputs(): iterable
    {
        yield 'sin niveles' => [null];
        yield 'no es JSON' => ['1,2'];
        yield 'un objeto' => ['{"a": 1}'];
        yield 'vacío' => ['[1, ""]'];
        yield 'decimal' => ['[1, "1.5"]'];
        yield 'negativo' => ['[1, -2]'];
        yield 'texto' => ['[1, "dos"]'];
    }

    #[DataProvider('badInputs')]
    public function test_it_refuses_digits_that_are_not_whole_numbers(mixed $input): void
    {
        $this->expectException(InvalidAccountLevels::class);

        AccountLevels::fromInput(['niveles' => $input]);
    }
}
