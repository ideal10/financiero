<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\Egreso\EgresoAsiento;
use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\Egreso\OrdenPorPagar;
use Modules\Tesoreria\Egreso\OrdenPorPagarLinea;
use Modules\Tesoreria\Egreso\RetencionOrden;
use PHPUnit\Framework\TestCase;

/**
 * The voucher lines of a disbursement with conta_pago 1, with the withholdings
 * shared among the order's lines as the obligation did.
 */
final class EgresoAsientoTest extends TestCase
{
    public function test_each_line_debits_its_order_account_and_credits_the_bank_for_its_net_value(): void
    {
        $lines = (new EgresoAsiento())->lines($this->order(), new FormaPago(FormaPago::TRANSFER, '111006', '678', '77'));

        $this->assertSame([
            ['2401', '900', '02', 'Pago HONORARIOS', '564', '0', ''],
            ['111006', '900', '02', 'Pago Banco HONORARIOS', '0', '564', '77'],
            ['2402', '900', '03', 'Pago MATERIALES', '376', '0', ''],
            ['111006', '900', '03', 'Pago Banco MATERIALES', '0', '376', '77'],
        ], $this->table($lines));
    }

    public function test_every_withholding_row_counts_whatever_its_state(): void
    {
        $order = $this->order([$this->withholding(40, status: 'N')]);

        $this->assertSame([24.0, 16.0], (new EgresoAsiento())->withheldByLine($order));
    }

    public function test_the_shares_of_each_withholding_add_up_to_its_value(): void
    {
        $order = $this->order([$this->withholding(100), $this->withholding(10.01)], lineValues: [333, 333, 334]);

        // 33 + 34 + 33 de la primera; 3 + 4 + 3.01 de la segunda.
        $withheld = (new EgresoAsiento())->withheldByLine($order);

        $this->assertSame([36.0, 38.0, 36.01], $withheld);
        $this->assertSame(110.01, round(array_sum($withheld), 2));
    }

    public function test_what_is_paid_is_the_net_value_of_the_order(): void
    {
        $order = $this->order([$this->withholding(77), $this->withholding(13)], lineValues: [333, 333, 334]);

        $lines = (new EgresoAsiento())->lines($order, new FormaPago(FormaPago::CASH, '110501'));

        $this->assertSame(910.0, round(array_sum(array_map(static fn (ComprobanteLine $line): float => (float) $line->debit, $lines)), 2));
        $this->assertSame(910.0, round(array_sum(array_map(static fn (ComprobanteLine $line): float => (float) $line->credit, $lines)), 2));
    }

    public function test_a_line_whose_net_value_is_not_positive_gets_no_lines(): void
    {
        $order = $this->order([$this->withholding(600)], lineValues: [600, 0]);

        $this->assertSame([], (new EgresoAsiento())->lines($order, new FormaPago(FormaPago::CASH, '110501')));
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
            );
        }

        return new OrdenPorPagar('50', '2026', '2026-02-01', '7', '900', 'ANA PEREZ', '', 'HONORARIOS', 1000, 60, 0, 0, '1', $lines, $withholdings ?? [
            $this->withholding(40),
            $this->withholding(20, forThirdParties: true),
        ]);
    }

    private function withholding(float $value, bool $forThirdParties = false, string $status = 'S'): RetencionOrden
    {
        return new RetencionOrden('01', 'ICA', 4, $value, $status, $forThirdParties, []);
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
