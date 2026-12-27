<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use InvalidArgumentException;
use Modules\Tesoreria\Egreso\InvalidEgreso;
use Modules\Tesoreria\Egreso\OrdenPorPagar;
use Modules\Tesoreria\Egreso\OrdenPorPagarLinea;
use Modules\Tesoreria\Egreso\PagoOrden;
use Modules\Tesoreria\Egreso\PagoRubro;
use Modules\Tesoreria\Egreso\PagosAnteriores;
use Modules\Tesoreria\Egreso\PagosSql;
use Modules\Tesoreria\Egreso\RetencionOrden;
use PHPUnit\Framework\TestCase;

/**
 * Cuánto paga un egreso de cada rubro y cuánto retiene, completo o por partes.
 */
final class PagoOrdenTest extends TestCase
{
    public function test_a_full_payment_shares_each_withholding_like_the_obligation(): void
    {
        $paid = PagoOrden::of($this->order([333, 333, 334], [100, 10.01]), new PagosAnteriores());

        // 33 + 34 + 33 de la primera; 3 + 4 + 3.01 de la segunda.
        $this->assertSame([36.0, 38.0, 36.01], array_map(static fn (PagoRubro $line): float => $line->withheldTotal(), $paid->lines));
        $this->assertSame([1000.0, 110.01, 889.99], [$paid->gross(), $paid->withheld(), $paid->net()]);
        $this->assertTrue($paid->isLast());
    }

    public function test_any_split_adds_up_to_the_order_line_by_line(): void
    {
        $order = $this->order([333.33, 1000, 0.67], [77, 13, 0.5]);
        $full = PagoOrden::of($order, new PagosAnteriores());
        foreach ([[[1 => 0.01], [1 => 100.0, 2 => 999.99], null], [[2 => 500.0], [2 => 250.5], [1 => 333.33, 3 => 0.67], null], [[1 => 111.11], [1 => 111.11], [1 => 111.11], null]] as $split) {
            $gross = $withheld = [];
            foreach ($split as $requested) {
                $paid = PagoOrden::of($order, new PagosAnteriores([], $gross, $withheld), $requested);
                foreach ($paid->lines as $line) {
                    $gross[$line->line->id] = round(($gross[$line->line->id] ?? 0) + $line->gross, 2);
                    foreach ($line->withheld as $id => $value) {
                        $this->assertGreaterThanOrEqual(0, $value);
                        $withheld[$line->line->id][$id] = round(($withheld[$line->line->id][$id] ?? 0) + $value, 2);
                    }
                }
            }
            $this->assertTrue($paid->isLast());
            $this->assertSame([1 => 333.33, 2 => 1000.0, 3 => 0.67], $gross);
            foreach ($full->lines as $line) {
                $this->assertSame($line->withheld, $withheld[$line->line->id]);
            }
        }
    }

    public function test_the_withholding_goes_in_proportion_to_what_is_paid(): void
    {
        $order = $this->order([1000], [100]);

        $this->assertSame([25.0, 225.0], [PagoOrden::of($order, new PagosAnteriores(), [1 => 250.0])->withheld(), PagoOrden::of($order, new PagosAnteriores(), [1 => 250.0])->net()]);
    }

    public function test_an_order_without_balance_is_refused(): void
    {
        $this->expectException(InvalidEgreso::class);
        $this->expectExceptionMessage(PagoOrden::NO_BALANCE);
        PagoOrden::of($this->order([100], []), new PagosAnteriores([], [1 => 100.0]));
    }

    public function test_the_expressions_only_take_aliases_and_dates(): void
    {
        $this->assertStringContainsString('TD.valor)', PagosSql::rubro('TE', 'TD'));
        foreach ([static fn () => PagosSql::rubro('e; DROP', 'd'), static fn () => PagosSql::saldo('o', "2026' OR 1"), static fn () => PagosSql::ultimoEgreso('o.id_orden)')] as $call) {
            try {
                $call();
                $this->fail('Se aceptó un texto que no es un alias ni una fecha.');
            } catch (InvalidArgumentException) {
            }
        }
    }

    /**
     * @param  list<float|int>  $lineValues
     * @param  list<float|int>  $withholdings
     */
    private function order(array $lineValues, array $withholdings): OrdenPorPagar
    {
        $lines = array_map(static fn (int $index): OrdenPorPagarLinea => new OrdenPorPagarLinea('2.1.0'.$index, 'RUBRO', '1.2.1', 'SGP', '1', '16', '', '', '', 'CSF', '', (float) $lineValues[$index], '2401', '02', $index + 1), array_keys($lineValues));

        return new OrdenPorPagar('50', '2026', '2026-02-01', '7', '900', 'ANA PEREZ', '', 'PAGO', array_sum($lineValues), array_sum($withholdings), 0, 0, '1', $lines, array_map(
            static fn (int $index): RetencionOrden => new RetencionOrden('0'.$index, 'ICA', 4, (float) $withholdings[$index], 'S', false, [], 'r'.$index),
            array_keys($withholdings),
        ));
    }
}
