<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Nomina;

use DomainException;
use Modules\Tesoreria\Nomina\PagoEmpleado;
use PHPUnit\Framework\TestCase;

final class PagoEmpleadoTest extends TestCase
{
    public function test_it_subtracts_the_negative_value_of_the_same_variable_and_rubro(): void
    {
        $payment = PagoEmpleado::of('200', [self::row('01', '1000000', '1100000'), self::row('01', '-200000', '-200000')]);

        $this->assertSame([['01', 800000.0, 900000.0]], self::lines($payment));
        $this->assertSame([800000.0, 900000.0], [$payment->net, $payment->accrued]);
    }

    public function test_it_keeps_apart_what_comes_from_another_contract_variable_or_rubro(): void
    {
        $payment = PagoEmpleado::of('200', [
            self::row('01', '1000', '1000'),
            self::row('01', '-100', '-100', ['presupuesto' => ['cuentaPresu' => '2.2']]),
            self::row('01', '50', '50', ['id' => '8']),
            self::row('05', '30', '30'),
        ]);

        $this->assertSame([['01', 1000.0, 1000.0], ['01', -100.0, -100.0], ['01', 50.0, 50.0], ['05', 30.0, 30.0]], self::lines($payment));
        $this->assertSame(980.0, $payment->net);
    }

    public function test_the_order_of_the_rubros_does_not_matter_and_their_share_does(): void
    {
        $half = ['cuentaPresu' => '2.1', 'porcentaje' => '50'];
        $other = ['cuentaPresu' => '2.2', 'porcentaje' => '50'];

        $payment = PagoEmpleado::of('200', [
            self::row('01', '100', '100', ['presupuesto' => [$half, $other]]),
            self::row('01', '-40', '-40', ['presupuesto' => [$other, $half]]),
            self::row('01', '10', '10', ['presupuesto' => [['porcentaje' => '60'] + $half, ['porcentaje' => '40'] + $other]]),
        ]);

        $this->assertSame([['01', 60.0, 60.0], ['01', 10.0, 10.0]], self::lines($payment));
    }

    public function test_without_a_rubro_each_cost_center_is_a_line(): void
    {
        $payment = PagoEmpleado::of('200', [
            self::row('01', '100', '100', ['presupuesto' => [], 'centro_costo' => '01']),
            self::row('01', '-40', '-40', ['presupuesto' => [], 'centro_costo' => '02']),
        ]);

        $this->assertSame([['01', 100.0, 100.0], ['01', -40.0, -40.0]], self::lines($payment));
    }

    public function test_what_cancels_out_is_not_a_line(): void
    {
        $payment = PagoEmpleado::of('200', [self::row('01', '100', '100'), self::row('05', '70.1', '70.1'), self::row('05', '-70.1', '-70.1')]);

        $this->assertSame([['01', 100.0, 100.0]], self::lines($payment));
    }

    public function test_it_refuses_to_pay_nothing_or_less(): void
    {
        foreach ([[], [self::row('01', '100', '100'), self::row('01', '-100', '-100')], [self::row('01', '100', '100'), self::row('05', '-300', '-300')]] as $rows) {
            try {
                PagoEmpleado::of('200', $rows);
                $this->fail('It paid '.json_encode($rows));
            } catch (DomainException $e) {
                $this->assertSame('El valor neto a pagar para el tercero 200 debe ser mayor a cero.', $e->getMessage());
            }
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function row(string $variable, string $net, string $accrued, array $values = []): array
    {
        return $values + ['id' => '7', 'tipo_pago' => $variable, 'valor_neto' => $net, 'total' => $accrued, 'presupuesto' => ['cuentaPresu' => '2.1', 'centroCosto' => '01']];
    }

    /**
     * @return list<array{string, float, float}>
     */
    private static function lines(PagoEmpleado $payment): array
    {
        return array_map(static fn (array $line): array => [$line['tipo_pago'], $line['valor_neto'], $line['total']], $payment->lines);
    }
}
