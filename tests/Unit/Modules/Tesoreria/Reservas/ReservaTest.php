<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\AdicionIngreso;
use Modules\Tesoreria\Reservas\InvalidReserva;
use Modules\Tesoreria\Reservas\Reserva;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReservaTest extends TestCase
{
    private const array INPUT = ['fecha' => '2026-03-10', 'acuerdo' => '5', 'concepto' => ' Recaudo ', 'valores' => '{"1":"250.7"}'];

    public function test_it_reads_the_input(): void
    {
        $reserve = Reserva::fromInput(self::INPUT);

        $this->assertSame(['2026-03-10', 5, 'Recaudo', [1 => 250.7]], [$reserve->date, $reserve->agreement, $reserve->concept, $reserve->values]);
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('invalidInputs')]
    public function test_bad_input_is_refused(array $change, string $message): void
    {
        $this->expectException(InvalidReserva::class);
        $this->expectExceptionMessage($message);

        Reserva::fromInput($change + self::INPUT);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidInputs(): array
    {
        return [
            'sin fecha' => [['fecha' => ''], Reserva::MISSING_DATA],
            'fecha que no existe' => [['fecha' => '2026-02-30'], Reserva::MISSING_DATA],
            'sin acto' => [['acuerdo' => ''], Reserva::MISSING_DATA],
            'sin concepto' => [['concepto' => '  '], Reserva::MISSING_DATA],
            'concepto muy largo' => [['concepto' => str_repeat('á', 201)], Reserva::LONG_CONCEPT],
            'valor que no es un número' => [['valores' => '{"1":"x"}'], Reserva::NEGATIVE],
        ];
    }

    public function test_a_concept_of_200_letters_fits(): void
    {
        $this->assertSame(200, mb_strlen(Reserva::fromInput(['concepto' => str_repeat('á', 200)] + self::INPUT)->concept));
    }

    public function test_an_income_without_a_typed_value_collects_what_is_pending(): void
    {
        $line = new AdicionIngreso(1, '1.2.10.01', '1.2.1', '1', 'CSF', '16', 100.5, 40.0);

        $this->assertSame(60.5, (new Reserva('2026-03-10', 5, 'X'))->valueOf($line));
        $this->assertSame(60.5, (new Reserva('2026-03-10', 5, 'X', [1 => 60.5]))->valueOf($line));

        // La legacy comparaba solo las partes enteras: 60.9 pasaba.
        $this->expectExceptionMessage(Reserva::ABOVE_ADDITION);
        (new Reserva('2026-03-10', 5, 'X', [1 => 60.9]))->valueOf($line);
    }

    public function test_a_reserve_is_known_by_its_account_or_its_expense_validity(): void
    {
        $this->assertTrue(AdicionIngreso::isReserve('1.2.10.01', '1'));
        $this->assertTrue(AdicionIngreso::isReserve('1.1.01.02.211', '2'));
        $this->assertTrue(AdicionIngreso::isReserve('1.1.01.02.211', '7'));
        $this->assertFalse(AdicionIngreso::isReserve('1.2.10.02', '1'));
        $this->assertFalse(AdicionIngreso::isReserve('1.2.10.010', '3'));
    }
}
