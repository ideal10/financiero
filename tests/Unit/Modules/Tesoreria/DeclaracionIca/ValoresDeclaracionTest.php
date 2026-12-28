<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DeclaracionIca;

use Modules\Tesoreria\DeclaracionIca\ValoresDeclaracion;
use PHPUnit\Framework\TestCase;

final class ValoresDeclaracionTest extends TestCase
{
    public function test_the_total_adds_and_subtracts_as_the_form_does(): void
    {
        $values = ValoresDeclaracion::fromRow((object) [
            'industria' => '747000', 'bomberil' => '37000', 'retenciones' => '499800', 'formulario_id28' => '200', 'antivigant' => '100', 'antivigact' => '1100', 'sanciones' => '10',
            'formulario_id26' => '3', 'formulario_id32' => '7', 'formulario_id39' => '27000',
        ]);

        $this->assertSame(500000.0, $values->withholdings);
        $this->assertSame(10.0, $values->exemptions);
        $this->assertSame(312000.0, $values->total());
    }

    public function test_the_discount_is_counted_once_and_its_percentage_is_not_money(): void
    {
        $discount = static fn (array $row): float => ValoresDeclaracion::fromRow((object) $row)->discounts;

        $this->assertSame(504800.0, $discount(['vadescuento' => '10', 'valordescuento' => '504800', 'formulario_id36' => '483800', 'formulario_id36a' => '420700', 'formulario_id36b' => '63100', 'formulario_id36c' => '21000']));
        $this->assertSame(95.0, $discount(['vadescuento' => '5', 'formulario_id36' => '95']));
        $this->assertSame(80.0, $discount(['vadescuento' => '10', 'valordescuento' => '80']));
        $this->assertSame(0.0, $discount(['vadescuento' => '10']));
    }

    public function test_the_interest_is_line_37_or_its_split_or_the_old_column(): void
    {
        $interest = static fn (array $row): float => ValoresDeclaracion::fromRow((object) $row)->interest;

        $this->assertSame(30.0, $interest(['formulario_id37' => '30', 'formulario_id37a' => '20', 'formulario_id37b' => '6', 'formulario_id37c' => '4']));
        $this->assertSame(30.0, $interest(['formulario_id37' => '30']));
        $this->assertSame(12.0, $interest(['intereses' => '12']));
    }

    public function test_an_installment_takes_its_part_of_everything(): void
    {
        $values = ValoresDeclaracion::fromRow((object) ['industria' => '240', 'avisos' => '30', 'sanciones' => '30']);

        $this->assertSame([80.0, 10.0, 10.0, 100.0], [$values->share(1 / 3)->tax, $values->share(1 / 3)->signs, $values->share(1 / 3)->penalties, $values->share(1 / 3)->total()]);
        $this->assertSame($values, $values->share(1.0));
    }
}
