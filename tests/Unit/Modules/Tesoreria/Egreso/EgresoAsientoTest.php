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
 * The voucher lines teso-girarcheques-ccpet.php built with conta_pago 1;
 * each kept quirk of generaRetenciones() has its own test.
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

        $this->assertSame(24.0, (new EgresoAsiento())->withholdingShare($order, 600));
    }

    public function test_a_line_after_one_that_adds_up_to_more_than_100_is_skipped(): void
    {
        // 70 counts; 70 + 40 > 100 skips the 40; 40 + 10 counts the 10.
        $order = $this->order([$this->withholding(100, splits: [70, 40, 10])]);

        $this->assertSame(80.0, (new EgresoAsiento())->withholdingShare($order, 1000));
    }

    public function test_a_vat_withholding_takes_its_whole_value_once_per_definition_line(): void
    {
        $order = $this->order([$this->withholding(30, splits: [50, 50], isVat: true)]);

        $this->assertSame(36.0, (new EgresoAsiento())->withholdingShare($order, 600));
    }

    public function test_vat_shares_keep_cents_and_others_are_rounded_to_pesos(): void
    {
        $vat = $this->order([$this->withholding(10.01, splits: [100], isVat: true)]);
        $other = $this->order([$this->withholding(10.01, splits: [100])]);

        $this->assertSame(3.33, (new EgresoAsiento())->withholdingShare($vat, 333));
        $this->assertSame(3.0, (new EgresoAsiento())->withholdingShare($other, 333));
    }

    public function test_with_redondeo_miles_each_part_is_rounded_to_thousands(): void
    {
        $order = $this->order([$this->withholding(4000, splits: [50, 50])]);

        $this->assertSame(2000.0, (new EgresoAsiento(roundsToThousands: true))->withholdingShare($order, 600));
    }

    public function test_the_bank_credit_is_rounded_to_cents_and_a_medium_credit_is_not(): void
    {
        $order = $this->order([$this->withholding(1, splits: [100], isVat: true)], lineValues: [333.333]);

        $bank = $this->table((new EgresoAsiento())->lines($order, new FormaPago(FormaPago::CASH, '110501')));
        $medium = $this->table((new EgresoAsiento())->lines($order, new FormaPago(FormaPago::MEDIUM, '199001', mediumId: '1')));

        $this->assertSame('333', $bank[1][5]);
        $this->assertSame('333.003', $medium[1][5]);
        $this->assertSame('333.003', $bank[0][4]);
    }

    public function test_a_line_whose_net_value_is_not_positive_gets_no_lines(): void
    {
        $order = $this->order([$this->withholding(1000, splits: [100])], lineValues: [600, 0]);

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
            $this->withholding(20, splits: [100], forThirdParties: true),
        ]);
    }

    /**
     * @param  list<float>  $splits
     */
    private function withholding(float $value, array $splits = [50, 50], bool $isVat = false, bool $forThirdParties = false, string $status = 'S'): RetencionOrden
    {
        return new RetencionOrden('01', 'ICA', 4, $value, $status, $isVat, $forThirdParties, $splits, []);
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
