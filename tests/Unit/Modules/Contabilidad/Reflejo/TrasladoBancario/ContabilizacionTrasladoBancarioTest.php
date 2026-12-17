<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Reflejo\TrasladoBancario;

use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancario;
use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancarioLine;
use Modules\Contabilidad\Reflejo\TrasladoBancario\ContabilizacionTrasladoBancario;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use PHPUnit\Framework\TestCase;

final class ContabilizacionTrasladoBancarioTest extends TestCase
{
    public function test_an_internal_transfer_between_cost_centers_moves_the_banks_and_the_equity(): void
    {
        $lines = ContabilizacionTrasladoBancario::lines($this->transfer([$this->line('INT', originCostCenter: '01', destinationCostCenter: '02')]));

        $this->assertSame([
            ['111005', '900', '01', 'Traslado 77 Banco Origen', '0', '1500'],
            ['111006', '901', '02', 'Traslado 77 Banco Destino', '1500', '0'],
            ['310501', '900', '01', 'Traslado 77 Banco Origen', '1500', '0'],
            ['310502', '901', '02', 'Traslado 77 Banco Destino', '0', '1500'],
        ], self::rows($lines));
    }

    public function test_an_internal_transfer_within_a_cost_center_moves_only_the_banks(): void
    {
        $lines = ContabilizacionTrasladoBancario::lines($this->transfer([$this->line('INT', originCostCenter: '01', destinationCostCenter: '1')]));

        $this->assertCount(2, $lines);
    }

    public function test_an_outgoing_external_transfer_credits_the_origin_bank(): void
    {
        $lines = ContabilizacionTrasladoBancario::lines($this->transfer([$this->line('EXT')], originCode: '01'));

        $this->assertSame([
            ['111005', '900', '01', 'Traslado 77 Banco Origen', '0', '1500'],
            ['242590', '900', '01', 'Traslado 77 Banco Origen', '1500', '0'],
        ], self::rows($lines));
    }

    public function test_an_incoming_external_transfer_debits_the_local_destination_bank(): void
    {
        $lines = ContabilizacionTrasladoBancario::lines($this->transfer([$this->line('EXT')], originCode: '02'));

        $this->assertSame([
            ['111099', '900', '01', 'Traslado 77 Banco Origen', '1500', '0'],
            ['242590', '900', '01', 'Traslado 77 Banco Origen', '0', '1500'],
        ], self::rows($lines));
    }

    public function test_the_last_known_line_type_decides_how_every_line_is_booked(): void
    {
        $transfer = $this->transfer([$this->line('EXT'), $this->line('INT'), $this->line('???')]);

        $this->assertTrue($transfer->isPostedAsInternal());
        $this->assertCount(6, ContabilizacionTrasladoBancario::lines($transfer)); // two bank lines each, the cost centers being equal
    }

    public function test_the_status_and_direction_follow_the_legacy_page(): void
    {
        $this->assertFalse($this->transfer([], status: 'N')->isActive());
        $this->assertTrue($this->transfer([], status: 'R')->isActive());
        $this->assertSame('REVERSADO', $this->transfer([], status: 'R')->statusLabel());
        $this->assertSame(TrasladoBancario::OUTGOING, $this->transfer([], originCode: '1')->direction());
        $this->assertSame(TrasladoBancario::INCOMING, $this->transfer([], originCode: '02')->direction());
        $this->assertSame('', $this->transfer([], originCode: '')->direction());
        $this->assertSame(3000.0, $this->transfer([$this->line('EXT'), $this->line('EXT')])->total());
    }

    /**
     * @param  list<TrasladoBancarioLine>  $lines
     */
    private function transfer(array $lines, string $originCode = '01', string $status = 'S'): TrasladoBancario
    {
        return new TrasladoBancario(77, '2026-03-10', 'Traslado', $status, $originCode, 'Municipio', '01', '242590', $lines);
    }

    private function line(string $type, string $originCostCenter = '01', string $destinationCostCenter = '01'): TrasladoBancarioLine
    {
        return new TrasladoBancarioLine(
            $type,
            '01',
            'Municipio',
            '77',
            $originCostCenter,
            'Central',
            '123',
            '111005',
            '900',
            'Banco Origen',
            $destinationCostCenter,
            'Otro',
            '456',
            '111006',
            '901',
            'Banco Destino',
            1500.0,
            '111099',
            '310501',
            '310502',
        );
    }

    /**
     * @param  list<ComprobanteLine>  $lines
     * @return list<list<string>>
     */
    private static function rows(array $lines): array
    {
        return array_map(fn (ComprobanteLine $line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->debit, $line->credit], $lines);
    }
}
