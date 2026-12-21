<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\ReversionLiquidacion\NuevaReversion;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRecorder;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRepository;
use Modules\Tesoreria\ReversionLiquidacion\ReversionSearch;
use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaRepository;
use PHPUnit\Framework\TestCase;

/**
 * A settlement saved here is what the screens that consume transfer
 * settlements expect: Recaudo transferencia offers it to collect and
 * Reversión de liquidación offers it to reverse and builds its reversal
 * voucher (type 2028) from the voucher saved here (type 28).
 */
final class LiquidacionTransferenciaCompatibilityTest extends TestCase
{
    use LiquidacionTransferenciaTables;

    public function test_the_transfer_collection_offers_a_new_settlement_with_its_lines(): void
    {
        $con = $this->liquidationDatabase();
        $number = $this->recorder($con)->create($this->newSettlement(), $this->guard($con), $this->audit());

        $result = (new RecaudoTransferenciaRepository($this->throwawayConnection()))->pending('', 1, 5);

        // 10, 11 and 16 are the seeded pending ones; 12 is paid, 13 collected, 14 and 15 are not active.
        $this->assertSame([$number, 16, 11, 10], array_map(static fn ($settlement): int => $settlement->number, $result['rows']));
        $new = $result['rows'][0];
        $this->assertSame(['892', 'APORTES DE ABRIL', '1000.5', 1], [$new->thirdParty, $new->concept, $new->total, $new->paymentMedium]);
        $this->assertSame([['13', '16', '600.25'], ['14', '21', '400.25']], array_map(static fn ($line): array => [$line->income, $line->section, $line->value], $new->lines));
    }

    public function test_an_annulled_settlement_is_not_offered_to_collect(): void
    {
        $con = $this->liquidationDatabase();
        $number = $this->recorder($con)->create($this->newSettlement(), $this->guard($con), $this->audit());
        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());

        $numbers = array_map(static fn ($settlement): int => $settlement->number, (new RecaudoTransferenciaRepository($this->throwawayConnection()))->pending('', 1, 10)['rows']);

        $this->assertNotContains($number, $numbers);
    }

    public function test_the_reversal_offers_a_new_settlement_and_builds_its_reversal_voucher(): void
    {
        $con = $this->liquidationDatabase();
        $number = $this->recorder($con)->create($this->newSettlement(), $this->guard($con), $this->audit());

        $pending = (new ReversionRepository($this->throwawayConnection()))->pending(TipoLiquidacion::RecaudoTransferencia, new ReversionSearch('APORTES DE ABRIL'));
        $this->assertSame([$number], array_column(array_map(static fn ($liquidation): array => $liquidation->toArray(), $pending['rows']), 'number'));

        (new ReversionRecorder($con))->record(
            TipoLiquidacion::RecaudoTransferencia,
            new NuevaReversion($number, '2026-03-12', 'POR CAMBIO DE TERCERO', 'POR CAMBIO DE TERCERO'),
            $this->guard($con),
            $this->audit(),
        );

        $this->assertSame([['R', '2026-03-12']], $this->rows($con, "SELECT estado, fecha_reversion FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number} AND tipo_mov = '101'"));
        // The voucher saved here, with debit and credit swapped, as type 2028.
        $this->assertSame(
            [['1306', '0', '600.25'], ['4110', '600.25', '0']],
            array_map(static fn (array $row): array => [$row[0], $row[1], $row[2]], $this->rows($con, "SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 2028 AND numerotipo = {$number} ORDER BY id_det")),
        );
    }

    public function test_a_settlement_that_does_not_require_accounting_has_no_voucher_to_reverse(): void
    {
        $con = $this->liquidationDatabase();
        $number = $this->recorder($con)->create($this->newSettlement(['causacion' => '2']), $this->guard($con), $this->audit());

        try {
            (new ReversionRecorder($con))->record(
                TipoLiquidacion::RecaudoTransferencia,
                new NuevaReversion($number, '2026-03-12', 'POR CAMBIO DE TERCERO', 'POR CAMBIO DE TERCERO'),
                $this->guard($con),
                $this->audit(),
            );
            $this->fail('Reversed a settlement without a voucher.');
        } catch (InvalidComprobanteWrite) {
            // The store refuses a reversal voucher without lines: the settlement stays pending.
        }

        $this->assertSame([['S']], $this->rows($con, "SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number} AND tipo_mov = '101'"));
    }
}
