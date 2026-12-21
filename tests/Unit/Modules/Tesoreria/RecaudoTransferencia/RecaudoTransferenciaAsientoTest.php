<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use Modules\Tesoreria\RecaudoTransferencia\AfectacionPresupuestal;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaAsiento;
use PHPUnit\Framework\TestCase;

final class RecaudoTransferenciaAsientoTest extends TestCase
{
    public function test_every_debit_row_of_a_normal_account_credits_it_and_debits_the_account_collected_in(): void
    {
        $lines = RecaudoTransferenciaAsiento::lines('111005', '892', '02', 'Alumbrado público', '600.25', [
            ['cuenta' => '4110', 'debito' => 'S', 'tipocuenta' => 'N'],
            ['cuenta' => '4111', 'debito' => 'S', 'tipocuenta' => 'N'],
        ]);

        $this->assertCount(4, $lines);
        // strtoupper() leaves the accented letter alone, as the legacy page did.
        $this->assertSame(['4110', '892', '02', 'Ingreso ALUMBRADO PúBLICO', '0', '600.25'], [$lines[0]->account, $lines[0]->thirdParty, $lines[0]->costCenter, $lines[0]->detail, $lines[0]->debit, $lines[0]->credit]);
        $this->assertSame(['111005', '600.25', '0'], [$lines[1]->account, $lines[1]->debit, $lines[1]->credit]);
        $this->assertSame('4111', $lines[2]->account);
    }

    public function test_the_other_rows_of_the_concept_give_no_lines(): void
    {
        $this->assertSame([], RecaudoTransferenciaAsiento::lines('111005', '892', '02', 'Aseo', '10', [
            ['cuenta' => '2401', 'debito' => 'N', 'tipocuenta' => 'N'],
            ['cuenta' => '', 'debito' => 'S', 'tipocuenta' => 'B'],
        ]));
        $this->assertSame([], RecaudoTransferenciaAsiento::lines('111005', '892', '02', 'Aseo', '10', []));
    }

    public function test_the_budget_rows_skip_the_lines_without_a_budget_account_and_a_single_line_carries_the_value_as_written(): void
    {
        $this->assertSame(
            [['account' => '1.1.02.01', 'value' => '600.25', 'year' => '2026', 'source' => '1.2.3', 'product' => 'CPC-1', 'section' => '16', 'medium' => 'SSF', 'expenseValidity' => 1]],
            AfectacionPresupuestal::rows([['porcentaje' => '100', 'cuentapres' => '1.1.02.01', 'cuenta_clasificadora' => 'CPC-1']], '600.25', '2026', '1.2.3', '16', false),
        );
        $this->assertSame('CSF', AfectacionPresupuestal::rows([['porcentaje' => '100', 'cuentapres' => '1', 'cuenta_clasificadora' => '']], '1', '2026', '', '', true)[0]['medium']);
    }

    public function test_each_line_takes_its_percentage_of_the_value_and_the_last_takes_what_is_left(): void
    {
        $lines = [
            ['porcentaje' => '85.73', 'cuentapres' => '1.1.02.01', 'cuenta_clasificadora' => 'CPC-1'],
            ['porcentaje' => '14.27', 'cuentapres' => '', 'cuenta_clasificadora' => ''],
            ['porcentaje' => '0', 'cuentapres' => '1.1.02.02', 'cuenta_clasificadora' => ''],
        ];

        // 100.01 x 85.73% rounds to 85.74; the second line takes the rest, 14.27; the third has none.
        $this->assertSame(['85.74', '14.27', '0'], AfectacionPresupuestal::shares($lines, '100.01'));
        $rows = AfectacionPresupuestal::rows($lines, '100.01', '2026', '1.2.3', '16', true);
        $this->assertSame([['1.1.02.01', '85.74'], ['1.1.02.02', '0']], array_map(static fn (array $row): array => [$row['account'], $row['value']], $rows));
    }

    public function test_percentages_that_do_not_add_up_to_100_leave_the_rest_unposted(): void
    {
        $this->assertSame(['60', '20'], AfectacionPresupuestal::shares([['porcentaje' => '60'], ['porcentaje' => '20']], '100'));
    }
}
