<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\AdicionIngreso;
use Modules\Tesoreria\Reservas\InvalidReserva;
use Modules\Tesoreria\Reservas\Reserva;
use PHPUnit\Framework\TestCase;

final class ReservaTest extends TestCase
{
    public function test_it_reads_the_posted_collection(): void
    {
        $reserve = Reserva::fromInput(['fecha' => '2026-03-10', 'vigencia' => '2026', 'acuerdo' => '5', 'concepto' => 'Recaudo, "2026"', 'valores' => '{"1":"250.5","3":0}']);

        $this->assertSame(['2026-03-10', '2026', 5, 'Recaudo, "2026"', [1 => 250.5, 3 => 0.0]], [$reserve->date, $reserve->fiscalYear, $reserve->agreement, $reserve->concept, $reserve->values]);
    }

    public function test_a_missing_header_field_is_refused(): void
    {
        foreach (['fecha', 'vigencia', 'acuerdo', 'concepto'] as $field) {
            $input = ['fecha' => '2026-03-10', 'vigencia' => '2026', 'acuerdo' => '5', 'concepto' => 'X'];
            $input[$field] = ' ';
            try {
                Reserva::fromInput($input);
                $this->fail("{$field} vacío fue aceptado");
            } catch (InvalidReserva $e) {
                $this->assertSame(Reserva::MISSING_DATA, $e->getMessage());
            }
        }
    }

    public function test_a_value_that_is_not_a_number_is_refused(): void
    {
        $this->expectExceptionMessage(Reserva::NEGATIVE);

        Reserva::fromInput(['fecha' => '2026-03-10', 'vigencia' => '2026', 'acuerdo' => '5', 'concepto' => 'X', 'valores' => '{"1":"abc"}']);
    }

    public function test_a_line_keeps_the_addition_value_unless_typed(): void
    {
        $reserve = new Reserva('2026-03-10', '2026', 5, 'X', [1 => 100.0]);

        $this->assertSame(100.0, $reserve->valueOf($this->line(1)));
        $this->assertSame(600.0, $reserve->valueOf($this->line(2)));
    }

    public function test_values_are_checked_by_their_whole_part_as_the_legacy_screen_did(): void
    {
        $this->assertSame(600.9, Reserva::checkedValue(600.9, 600.0));
        $this->assertSame(-0.5, Reserva::checkedValue(-0.5, 600.0));
        $this->expectExceptionMessage(Reserva::ABOVE_ADDITION);
        Reserva::checkedValue(601.0, 600.0);
    }

    public function test_a_negative_value_is_refused(): void
    {
        $this->expectExceptionMessage(Reserva::NEGATIVE);

        Reserva::checkedValue(-1.0, 600.0);
    }

    private function line(int $id): AdicionIngreso
    {
        return new AdicionIngreso($id, '1.1.01', '1.2.1', '1', 'CSF', 600.0);
    }
}
