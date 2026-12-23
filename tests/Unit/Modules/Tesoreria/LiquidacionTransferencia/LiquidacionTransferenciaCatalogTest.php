<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use PHPUnit\Framework\TestCase;

final class LiquidacionTransferenciaCatalogTest extends TestCase
{
    use LiquidacionTransferenciaTables;

    public function test_the_picker_lists_the_active_incomes_the_non_numeric_codes_first(): void
    {
        $this->liquidationDatabase();

        $this->assertSame(['ZETA', '13', '14', '15', '16', '17', '19'], array_column($this->catalog()->incomes(), 'code'));
    }

    public function test_an_income_is_usable_when_it_books_no_budget_or_has_an_account_and_a_source(): void
    {
        $con = $this->liquidationDatabase();

        $usable = array_column($this->catalog()->incomes(), 'usable', 'code');

        // 13 and 14 have an account and an active source; 15, 19 and ZETA do not affect the budget; 17 is not parametrized.
        $this->assertSame(['ZETA' => true, '13' => true, '14' => true, '15' => true, '16' => true, '17' => false, '19' => true], $usable);

        // Without an active source an income that books in the budget cannot be chosen.
        $con->query("UPDATE tesoingresos_fuentes SET estado = 'N' WHERE codigo = '13'");
        $this->assertFalse(array_column($this->catalog()->incomes(), 'usable', 'code')['13']);
    }

    public function test_an_income_says_whether_its_parameters_ask_for_a_voucher(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("UPDATE tesoingresos SET gravado = '' WHERE codigo = '15'");

        $accounted = array_column($this->catalog()->incomes(), 'accounted', 'code');

        // 13 has gravado S, 14 has N and 15 was left blank: the voucher skips both.
        $this->assertSame([true, false, false], [$accounted['13'], $accounted['14'], $accounted['15']]);
    }

    public function test_a_simple_income_offers_its_active_named_sources(): void
    {
        $this->liquidationDatabase();

        $incomes = array_column($this->catalog()->incomes(), null, 'code');

        $this->assertSame([['code' => '1.2.3', 'name' => 'SOBRETASA', 'percentage' => '', 'section' => '']], $incomes['13']['sources']);
        // 4.5.6 is inactive: only the active source is offered.
        $this->assertSame(['1.2.3'], array_column($incomes['14']['sources'], 'code'));
        $this->assertSame([], $incomes['15']['sources']);
    }

    public function test_a_compound_income_offers_the_lines_of_its_latest_vigencia_with_percentage_and_section(): void
    {
        $this->liquidationDatabase();

        $income = array_column($this->catalog()->incomes(), null, 'code')['16'];

        // Fixed: the legacy picker also listed the 2025 line, which doubled the settlement.
        $this->assertSame('C', $income['type']);
        $this->assertSame([
            ['code' => '1.2.3', 'name' => 'SOBRETASA', 'percentage' => '60', 'section' => '16'],
            // The source 9.9.9 has no name, so the line offers a blank source.
            ['code' => '', 'name' => '', 'percentage' => '40', 'section' => '21'],
        ], $income['sources']);
    }

    public function test_it_lists_the_active_sections_and_the_name_of_any_income(): void
    {
        $this->liquidationDatabase();

        $this->assertSame([['code' => '16', 'name' => 'ADMINISTRACION CENTRAL'], ['code' => '21', 'name' => 'FONDO LOCAL']], $this->catalog()->sections());
        $this->assertSame('Alumbrado publico', $this->catalog()->incomeName('13'));
        $this->assertSame('Inactivo', $this->catalog()->incomeName('18'));
        $this->assertNull($this->catalog()->incomeName('99'));
    }

    public function test_legacy_quirk_a_section_without_a_cost_center_books_on_01(): void
    {
        $this->liquidationDatabase();

        $this->assertSame('02', $this->catalog()->costCenterOf('16'));
        $this->assertSame('01', $this->catalog()->costCenterOf('21'));
    }

    public function test_legacy_quirk_the_concept_accounts_are_the_newest_version_of_each_side_whatever_the_date(): void
    {
        $this->liquidationDatabase();

        // getConceptoDet() compared the date with an always-true expression: the 2025 version, not the 2020 one.
        $this->assertSame(
            [['1306', 'S', 'N'], ['4110', 'N', 'S']],
            array_map(static fn (array $row): array => [$row['cuenta'], $row['debito'], $row['credito']], $this->catalog()->conceptAccounts('102', '02')),
        );
        $this->assertSame([['1305'], ['4110']], array_map(static fn (array $row): array => [$row['cuenta']], $this->catalog()->conceptAccounts('102', '01')));
        $this->assertSame([], $this->catalog()->conceptAccounts('105', '01'));
    }

    public function test_the_lines_of_an_income_are_those_of_its_latest_vigencia_with_the_gravado_flag(): void
    {
        $this->liquidationDatabase();

        $lines = $this->catalog()->incomeLines('16');

        $this->assertSame([['102', '60', '2026', 'S'], ['104', '40', '2026', 'S']], array_map(static fn (array $line): array => [$line['concepto'], $line['porcentaje'], $line['vigencia'], $line['contabiliza']], $lines));
        $this->assertSame([], $this->catalog()->incomeLines('99'));
    }
}
