<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use Modules\Tesoreria\RecaudoTransferencia\CuentaRecaudo;
use Modules\Tesoreria\RecaudoTransferencia\Liquidacion;
use Modules\Tesoreria\RecaudoTransferencia\LiquidacionLine;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferencia;
use PHPUnit\Framework\TestCase;

final class LiquidacionTest extends TestCase
{
    public function test_a_line_keeps_the_value_as_the_database_text_and_shows_it_as_a_number(): void
    {
        $line = LiquidacionLine::fromRow(['ingreso' => '13', 'nombre_ingreso' => 'ALUMBRADO', 'cc' => '16', 'nombre_centro' => 'CENTRAL', 'fuente' => '1.2.3', 'nombre_fuente' => 'SOBRETASA', 'valor' => '1234.5678']);

        $this->assertSame('1234.5678', $line->value);
        $this->assertSame(
            ['income' => '13', 'income_name' => 'ALUMBRADO', 'section' => '16', 'section_name' => 'CENTRAL', 'source' => '1.2.3', 'source_name' => 'SOBRETASA', 'value' => 1234.5678],
            $line->toArray(),
        );
    }

    public function test_a_settlement_with_medio_pago_1_is_collected_in_a_bank_and_any_other_in_a_medium(): void
    {
        $this->assertTrue($this->settlement(1)->withFunds());
        $this->assertFalse($this->settlement(1)->isCollectedInMedium());
        $this->assertFalse($this->settlement(2)->withFunds());
        $this->assertTrue($this->settlement(2)->isCollectedInMedium());
        // Legacy quirk: the oldest settlements have medio_pago 0: picked from the media, read back from the banks.
        $this->assertFalse($this->settlement(0)->withFunds());
        $this->assertFalse($this->settlement(0)->isCollectedInMedium());
    }

    public function test_a_settlement_shows_its_total_as_a_number_and_its_lines(): void
    {
        $line = new LiquidacionLine('13', 'ALUMBRADO', '16', 'CENTRAL', '1.2.3', 'SOBRETASA', '10.5');
        $settlement = Liquidacion::fromRow(
            ['id_recaudo' => 10.0, 'fecha' => '2026-03-01', 'tercero' => '892', 'concepto' => 'Aportes', 'total' => '10.5', 'medio_pago' => 1, 'estado' => 'S'],
            'META',
            [$line],
        );

        $this->assertSame(
            ['number' => 10, 'date' => '2026-03-01', 'third_party' => '892', 'third_party_name' => 'META', 'concept' => 'Aportes', 'total' => 10.5, 'with_funds' => true, 'status' => 'S', 'lines' => [$line->toArray()]],
            $settlement->toArray(),
        );
    }

    public function test_a_bank_and_a_medium_are_told_apart_and_keyed_as_the_screen_posts_them(): void
    {
        $bank = CuentaRecaudo::fromBankRow(['ncuentaban' => '45050', 'tercero' => '800', 'cuenta' => '111005', 'razonsocial' => 'BANCO AGRARIO']);
        $medium = CuentaRecaudo::fromMediumRow(['id' => '1', 'nombre' => 'SSF FONPET', 'cuentacontable' => '190404001', 'tercero' => '899']);

        $this->assertTrue($bank->isBank());
        $this->assertSame('111005', $bank->key());
        $this->assertFalse($medium->isBank());
        $this->assertSame('1', $medium->key());
        $this->assertSame(['kind' => 'medio', 'key' => '1', 'number' => '899', 'holder' => '', 'account' => '190404001', 'name' => 'SSF FONPET', 'medium_id' => 1], $medium->toArray());
    }

    public function test_a_collection_shows_its_state_and_whether_it_was_collected_in_a_bank(): void
    {
        $collection = fn (string $status, string $medium): RecaudoTransferencia => new RecaudoTransferencia(7, '2026-03-06', $status, $this->settlement(1), null, $medium, [], []);

        $this->assertTrue($collection('S', '1')->isActive());
        $this->assertSame('Anulado', $collection('N', '1')->statusLabel());
        $this->assertSame('Reversado', $collection('R', '1')->statusLabel());
        $this->assertFalse($collection('N', '1')->isActive());
        $this->assertTrue($collection('S', '1')->isCollectedInBank());
        $this->assertFalse($collection('S', '2')->isCollectedInBank());
        // Legacy quirk: only mediopago 1 prints as a bank; the empty, 3 and 4 of older rows print as SSF.
        $this->assertFalse($collection('S', '')->isCollectedInBank());
        $this->assertNull($collection('S', '1')->toArray()['collected_in']);
    }

    private function settlement(int $medium): Liquidacion
    {
        return new Liquidacion(10, '2026-03-01', '892', 'META', 'Aportes', '10.5', $medium, 'S', []);
    }
}
