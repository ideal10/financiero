<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaAsiento;
use PHPUnit\Framework\TestCase;

final class LiquidacionTransferenciaAsientoTest extends TestCase
{
    public function test_each_account_of_the_concept_is_a_line_on_its_side_with_the_percentage_of_the_value(): void
    {
        $lines = LiquidacionTransferenciaAsiento::lines('892', '02', '13', 'Alumbrado publico', '600.25', '100', [
            ['cuenta' => '1306', 'debito' => 'S', 'credito' => 'N'],
            ['cuenta' => '4110', 'debito' => 'N', 'credito' => 'S'],
        ]);

        $this->assertSame(
            [['1306', '892', '02', 'Causacion 13 Alumbrado publico', '600.25', '0'], ['4110', '892', '02', 'Causacion 13 Alumbrado publico', '0', '600.25']],
            array_map(static fn ($line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->debit, $line->credit], $lines),
        );
    }

    public function test_legacy_quirk_the_amounts_are_value_times_percentage_with_no_rounding_to_cents(): void
    {
        $lines = LiquidacionTransferenciaAsiento::lines('892', '01', '13', 'X', '100.123', '33', [['cuenta' => '1305', 'debito' => 'S', 'credito' => 'N']]);

        // 100.123 * 0.33 is 33.04059, written as it is (the voucher store keeps up to 10 decimals).
        $this->assertSame('33.04059', $lines[0]->debit);
    }

    public function test_legacy_quirk_the_code_is_uppercased_and_the_name_is_not(): void
    {
        $lines = LiquidacionTransferenciaAsiento::lines('892', '01', 'ab', 'Cuota de Ñandú', '1', '100', [['cuenta' => '1305', 'debito' => 'S', 'credito' => 'N']]);

        $this->assertSame('Causacion AB Cuota de Ñandú', $lines[0]->detail);
    }

    public function test_a_row_that_is_not_a_debit_is_a_credit(): void
    {
        $lines = LiquidacionTransferenciaAsiento::lines('892', '01', '13', 'X', '5', '100', [['cuenta' => '4110', 'debito' => 'N', 'credito' => 'N']]);

        $this->assertSame(['0', '5'], [$lines[0]->debit, $lines[0]->credit]);
    }

    public function test_a_concept_without_accounts_has_no_lines(): void
    {
        $this->assertSame([], LiquidacionTransferenciaAsiento::lines('892', '01', '13', 'X', '5', '100', []));
    }
}
