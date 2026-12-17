<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePrueba;

use Modules\Contabilidad\BalancePrueba\TrialBalanceLine;
use Modules\Contabilidad\BalancePrueba\TrialBalanceReport;
use Modules\Contabilidad\BalancePrueba\TrialBalanceResult;
use PHPUnit\Framework\TestCase;

final class TrialBalanceReportTest extends TestCase
{
    public function test_it_reads_the_form_posted_by_the_balance_screens(): void
    {
        $report = TrialBalanceReport::fromRequest([
            'cuenta1' => '1',
            'cuenta2' => '9',
            'fecha' => '01/01/2026',
            'fecha2' => '31/12/2026',
            'dcuentas' => ['11', '1105'],
            'dncuentas' => ['EFECTIVO', ' CAJA '],
            'dsaldoant' => ['1.000,00', '500'],
            'ddebitos' => ['200,00', '100'],
            'dcreditos' => ['50,00', '0'],
            'dsaldo' => ['1.150,00', '600'],
            'tsaldoant' => '1500',
            'tdebito' => '300.5',
            'tcredito' => '50',
            'tsaldofinal' => '1750.5',
        ], 'ADMINISTRACIÓN');

        $this->assertSame('1 - 9', $report->accountRange());
        $this->assertSame('01/01/2026', $report->dateFrom);
        $this->assertSame('31/12/2026', $report->dateTo);
        $this->assertSame('ADMINISTRACIÓN', $report->costCenter);
        $this->assertEquals([
            new TrialBalanceLine('11', 'EFECTIVO', 1000.0, 200.0, 50.0, 1150.0),
            new TrialBalanceLine('1105', 'CAJA', 500.0, 100.0, 0.0, 600.0),
        ], $report->lines);
        $this->assertSame(1500.0, $report->totalOpeningBalance);
        $this->assertSame(300.5, $report->totalDebits);
        $this->assertSame(50.0, $report->totalCredits);
        $this->assertSame(1750.5, $report->totalClosingBalance);
    }

    public function test_missing_columns_print_blank_and_missing_totals_as_zero(): void
    {
        $report = TrialBalanceReport::fromRequest(['dcuentas' => ['11'], 'tdebito' => 'abc']);

        $this->assertEquals([new TrialBalanceLine('11', '', 0.0, 0.0, 0.0, 0.0)], $report->lines);
        $this->assertSame(0.0, $report->totalDebits);
        $this->assertSame('', $report->costCenter);
    }

    public function test_amounts_read_in_either_format_the_screens_post(): void
    {
        $report = TrialBalanceReport::fromRequest([
            'dcuentas' => ['11'],
            'dsaldoant' => ['-1.234.567,89'],
            'ddebitos' => ['1234567.89'],
            'dcreditos' => ['1.5'],
            'dsaldo' => ['1,5'],
        ]);

        $this->assertEquals([new TrialBalanceLine('11', '', -1234567.89, 1234567.89, 1.5, 1.5)], $report->lines);
    }

    public function test_the_account_range_shows_whichever_ends_were_given(): void
    {
        $this->assertSame('Todas', TrialBalanceReport::fromRequest([])->accountRange());
        $this->assertSame('11', TrialBalanceReport::fromRequest(['cuenta1' => '11'])->accountRange());
        $this->assertSame('11', TrialBalanceReport::fromRequest(['cuenta1' => '11', 'cuenta2' => '11'])->accountRange());
    }

    public function test_a_computed_balance_reports_its_lines_and_the_exported_totals(): void
    {
        $line = new TrialBalanceLine('11', 'EFECTIVO', 1.0, 2.0, 3.0, 0.0);
        $result = new TrialBalanceResult([$line], 2, 45703413.38499999, 2.0, 3.0, 0.0);

        $report = TrialBalanceReport::fromResult($result, ' 1 ', '', '01/01/2026', '31/12/2026', 'CENTRAL');

        $this->assertSame([$line], $report->lines);
        $this->assertSame(['1', '', '01/01/2026', '31/12/2026', 'CENTRAL'], [$report->accountFrom, $report->accountTo, $report->dateFrom, $report->dateTo, $report->costCenter]);
        $this->assertSame(45703413.385, $report->totalOpeningBalance);
    }
}
