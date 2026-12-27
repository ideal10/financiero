<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\Egreso\EgresoAsiento;
use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\Egreso\OrdenPorPagar;
use Modules\Tesoreria\Egreso\OrdenPorPagarLinea;
use Modules\Tesoreria\Egreso\PagoOrden;
use Modules\Tesoreria\Egreso\PagosAnteriores;
use Modules\Tesoreria\Egreso\RetencionOrden;
use PHPUnit\Framework\TestCase;

/**
 * Las líneas del comprobante de un egreso con conta_pago 1.
 */
final class EgresoAsientoTest extends TestCase
{
    public function test_each_line_debits_its_order_account_and_credits_the_bank_for_its_net_value(): void
    {
        $lines = $this->lines($this->order(), new FormaPago(FormaPago::TRANSFER, '111006', '678', '77'));

        $this->assertSame([
            ['2401', '900', '02', 'Pago HONORARIOS', '564', '0', ''],
            ['111006', '900', '02', 'Pago Banco HONORARIOS', '0', '564', '77'],
            ['2402', '900', '03', 'Pago MATERIALES', '376', '0', ''],
            ['111006', '900', '03', 'Pago Banco MATERIALES', '0', '376', '77'],
        ], $this->table($lines));
    }

    public function test_a_line_whose_net_value_is_not_positive_gets_no_lines(): void
    {
        $order = $this->order([$this->withholding(600)], lineValues: [600, 0]);

        $this->assertSame([], $this->lines($order, new FormaPago(FormaPago::CASH, '110501')));
    }

    public function test_a_line_that_is_not_paid_gets_no_lines(): void
    {
        $order = $this->order([]);
        $lines = (new EgresoAsiento())->lines('900', PagoOrden::of($order, new PagosAnteriores(), [2 => 100.0]), new FormaPago(FormaPago::CASH, '110501'));

        $this->assertSame([['2402', '100', '0'], ['110501', '0', '100']], array_map(static fn (ComprobanteLine $line): array => [$line->account, $line->debit, $line->credit], $lines));
    }

    /**
     * @return list<ComprobanteLine>
     */
    private function lines(OrdenPorPagar $order, FormaPago $payment): array
    {
        return (new EgresoAsiento())->lines($order->thirdParty, PagoOrden::of($order, new PagosAnteriores()), $payment);
    }

    /**
     * @param  list<RetencionOrden>|null  $withholdings
     * @param  list<float>  $lineValues
     */
    private function order(?array $withholdings = null, array $lineValues = [600, 400]): OrdenPorPagar
    {
        $lines = [];
        foreach ($lineValues as $index => $value) {
            $lines[] = new OrdenPorPagarLinea(
                $index === 0 ? '2.1.01' : '2.1.02',
                $index === 0 ? 'HONORARIOS' : 'MATERIALES',
                '1.2.1',
                'SGP',
                '1',
                '16',
                '',
                '',
                '',
                'CSF',
                '',
                (float) $value,
                $index === 0 ? '2401' : '2402',
                $index === 0 ? '02' : '03',
                $index + 1,
            );
        }

        return new OrdenPorPagar('50', '2026', '2026-02-01', '7', '900', 'ANA PEREZ', '', 'HONORARIOS', 1000, 60, 0, 0, '1', $lines, $withholdings ?? [
            $this->withholding(40),
            $this->withholding(20, '2'),
        ]);
    }

    private function withholding(float $value, string $id = '1'): RetencionOrden
    {
        return new RetencionOrden('0'.$id, 'ICA', 4, $value, 'S', $id === '2', [], $id);
    }

    /**
     * @param  list<ComprobanteLine>  $lines
     * @return list<list<string>>
     */
    private function table(array $lines): array
    {
        return array_map(fn (ComprobanteLine $line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->debit, $line->credit, $line->cheque], $lines);
    }
}
