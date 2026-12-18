<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\AdicionIngreso;
use Modules\Tesoreria\Superavit\InvalidSuperavit;
use Modules\Tesoreria\Superavit\Superavit;
use PHPUnit\Framework\TestCase;

final class SuperavitTest extends TestCase
{
    public function test_it_reads_the_posted_surplus(): void
    {
        $surplus = Superavit::fromInput(['fecha' => '2026-03-10', 'vigencia' => '2026', 'acuerdo' => '5', 'concepto' => 'Recaudo, "2026"', 'valores' => '{"1":"250.5","3":0}']);

        $this->assertSame(['2026-03-10', '2026', 5, 'Recaudo, "2026"', [1 => 250.5, 3 => 0.0]], [$surplus->date, $surplus->fiscalYear, $surplus->agreement, $surplus->concept, $surplus->values]);
    }

    public function test_a_missing_header_field_is_refused_with_the_legacy_message(): void
    {
        foreach (['fecha', 'vigencia', 'acuerdo', 'concepto'] as $field) {
            $input = ['fecha' => '2026-03-10', 'vigencia' => '2026', 'acuerdo' => '5', 'concepto' => 'X'];
            $input[$field] = ' ';
            try {
                Superavit::fromInput($input);
                $this->fail("{$field} vacío fue aceptado");
            } catch (InvalidSuperavit $e) {
                $this->assertSame(Superavit::MISSING_DATA, $e->getMessage());
            }
        }
    }

    public function test_a_line_keeps_the_addition_value_unless_typed(): void
    {
        $surplus = new Superavit('2026-03-10', '2026', 5, 'X', [1 => 100.0]);

        $this->assertSame(100.0, $surplus->valueOf($this->line(1)));
        $this->assertSame(600.0, $surplus->valueOf($this->line(2)));
    }

    public function test_values_are_checked_by_their_whole_part_as_the_legacy_screen_did(): void
    {
        $this->assertSame(600.9, Superavit::checkedValue(600.9, 600.0));
        $this->assertSame(-0.5, Superavit::checkedValue(-0.5, 600.0));
        $this->expectExceptionMessage(Superavit::ABOVE_ADDITION);
        Superavit::checkedValue(601.0, 600.0);
    }

    public function test_a_negative_value_is_refused(): void
    {
        $this->expectExceptionMessage(Superavit::NEGATIVE);

        Superavit::checkedValue(-1.0, 600.0);
    }

    private function line(int $id): AdicionIngreso
    {
        return new AdicionIngreso($id, '1.1.01', '1.2.1', '1', 'CSF', '16', '', 600.0);
    }
}
