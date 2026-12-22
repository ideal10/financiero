<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\TextoPaa;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TextoPaaTest extends TestCase
{
    public function test_a_key_ignores_accents_case_and_punctuation(): void
    {
        $this->assertSame('SELECCION ABREVIADA', TextoPaa::key(' Selección_abreviada '));
        $this->assertSame(TextoPaa::key('Presupuesto General de la Nación - PGN'), TextoPaa::key('Presupuesto General de la Nación – PGN'));
    }

    public function test_codes_are_split_however_they_are_separated_and_taken_once(): void
    {
        $this->assertSame(['80111701', '93141501', '53121602'], TextoPaa::codes("80111701\n93141501,   53121602-80111701 "));
        $this->assertSame([], TextoPaa::codes('  '));
    }

    /**
     * @param  array{int, int}|null  $expected
     */
    #[DataProvider('durations')]
    public function test_a_duration_reads_as_months_and_days(string $text, ?array $expected): void
    {
        $this->assertSame($expected === null ? null : ['months' => $expected[0], 'days' => $expected[1]], TextoPaa::duration($text));
    }

    /**
     * @return array<string, array{string, array{int, int}|null}>
     */
    public static function durations(): array
    {
        return [
            'months' => ['12 Meses', [12, 0]],
            'one month' => ['1 MES', [1, 0]],
            'a typo in the unit' => ['11 mese', [11, 0]],
            'days are not months' => ['345  dias', [0, 345]],
            'days with a wrong accent' => ['20 dìas', [0, 20]],
            'both' => ['3 meses y 15 días', [3, 15]],
            'years' => ['2 años', [24, 0]],
            'a number alone is months' => ['9', [9, 0]],
            'nothing' => ['', null],
            'text' => ['por definir', null],
        ];
    }

    #[DataProvider('amounts')]
    public function test_an_amount_reads_numbers_and_formatted_text(mixed $value, ?float $expected): void
    {
        $this->assertSame($expected, TextoPaa::amount($value));
    }

    /**
     * @return array<string, array{mixed, float|null}>
     */
    public static function amounts(): array
    {
        return [
            'a number' => [66000000, 66000000.0],
            'cents rounded' => [10.3831, 10.38],
            'colombian text' => ['$ 1.500.000,50', 1500000.5],
            'thousands with points' => ['1.500.000', 1500000.0],
            'thousands with commas' => ['1,500,000.50', 1500000.5],
            'decimal comma' => ['1500,5', 1500.5],
            'empty' => ['', null],
            'text' => ['por definir', null],
            'null' => [null, null],
        ];
    }
}
