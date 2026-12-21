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

    public function test_the_budget_rows_skip_the_lines_without_a_budget_account_and_carry_the_whole_value(): void
    {
        $rows = AfectacionPresupuestal::rows(
            [['cuentapres' => '1.1.02.01', 'cuenta_clasificadora' => 'CPC-1'], ['cuentapres' => '', 'cuenta_clasificadora' => 'CPC-2'], ['cuentapres' => '1.1.02.02', 'cuenta_clasificadora' => '']],
            '600.25',
            '2026',
            '1.2.3',
            '16',
            false,
        );

        $this->assertSame(
            [
                ['account' => '1.1.02.01', 'value' => '600.25', 'year' => '2026', 'source' => '1.2.3', 'product' => 'CPC-1', 'section' => '16', 'medium' => 'SSF', 'expenseValidity' => 1],
                ['account' => '1.1.02.02', 'value' => '600.25', 'year' => '2026', 'source' => '1.2.3', 'product' => '', 'section' => '16', 'medium' => 'SSF', 'expenseValidity' => 1],
            ],
            $rows,
        );
        $this->assertSame('CSF', AfectacionPresupuestal::rows([['cuentapres' => '1', 'cuenta_clasificadora' => '']], '1', '2026', '', '', true)[0]['medium']);
    }
}
