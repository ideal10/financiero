<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\AdicionIngreso;
use Modules\Tesoreria\Superavit\InvalidSuperavit;
use Modules\Tesoreria\Superavit\Superavit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SuperavitTest extends TestCase
{
    private const array INPUT = ['fecha' => '2026-03-10', 'acuerdo' => '5', 'concepto' => ' Recaudo ', 'valores' => '{"1":"250.7"}'];

    public function test_it_reads_the_input(): void
    {
        $surplus = Superavit::fromInput(self::INPUT);

        $this->assertSame(['2026-03-10', 5, 'Recaudo', [1 => 250.7]], [$surplus->date, $surplus->agreement, $surplus->concept, $surplus->values]);
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('invalidInputs')]
    public function test_bad_input_is_refused(array $change, string $message): void
    {
        $this->expectException(InvalidSuperavit::class);
        $this->expectExceptionMessage($message);

        Superavit::fromInput($change + self::INPUT);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidInputs(): array
    {
        return [
            'sin fecha' => [['fecha' => ''], Superavit::MISSING_DATA],
            'fecha que no existe' => [['fecha' => '2026-02-30'], Superavit::MISSING_DATA],
            'sin acto' => [['acuerdo' => ''], Superavit::MISSING_DATA],
            'sin concepto' => [['concepto' => '  '], Superavit::MISSING_DATA],
            'concepto muy largo' => [['concepto' => str_repeat('á', 201)], Superavit::LONG_CONCEPT],
            'valor que no es un número' => [['valores' => '{"1":"x"}'], Superavit::NEGATIVE],
        ];
    }

    public function test_a_concept_of_200_letters_fits(): void
    {
        $this->assertSame(200, mb_strlen(Superavit::fromInput(['concepto' => str_repeat('á', 200)] + self::INPUT)->concept));
    }

    public function test_an_income_without_a_typed_value_collects_what_is_pending(): void
    {
        $line = new AdicionIngreso(1, '1.2.10.02', '1.2.1', '1', 'CSF', '16', '', 100.5, 40.0);

        $this->assertSame(60.5, (new Superavit('2026-03-10', 5, 'X'))->valueOf($line));
        $this->assertSame(60.5, (new Superavit('2026-03-10', 5, 'X', [1 => 60.5]))->valueOf($line));

        // La legacy comparaba solo las partes enteras: 60.9 pasaba.
        $this->expectExceptionMessage(Superavit::ABOVE_ADDITION);
        (new Superavit('2026-03-10', 5, 'X', [1 => 60.9]))->valueOf($line);
    }

    public function test_only_1_2_10_is_a_balance_resource(): void
    {
        $this->assertTrue(AdicionIngreso::isBalanceResource('1.2.10.02'));
        $this->assertTrue(AdicionIngreso::isBalanceResource('1.2.10'));
        $this->assertFalse(AdicionIngreso::isBalanceResource('1.2.1'));
        $this->assertFalse(AdicionIngreso::isBalanceResource('1.2.100'));
    }
}
