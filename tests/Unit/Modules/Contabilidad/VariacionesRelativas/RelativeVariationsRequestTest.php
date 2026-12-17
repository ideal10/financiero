<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\VariacionesRelativas;

use Modules\Contabilidad\VariacionesRelativas\RelativeVariationsRequest;
use Modules\Contabilidad\VariacionesRelativas\ReportingPeriod;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RelativeVariationsRequestTest extends TestCase
{
    public function test_the_criteria_take_the_fiscal_year_and_an_active_period(): void
    {
        $criteria = RelativeVariationsRequest::criteria(['vigencias' => ' 2026 ', 'periodos' => '2'], $this->periods());

        $this->assertSame([2026, '10406'], [$criteria->fiscalYear, $criteria->period->code]);
    }

    public function test_a_missing_fiscal_year_or_an_unknown_period_is_refused(): void
    {
        foreach ([[['periodos' => '2'], 'Seleccione la vigencia.'], [['vigencias' => '26', 'periodos' => '2'], 'Seleccione la vigencia.'], [['vigencias' => '2026', 'periodos' => '9'], 'Seleccione el periodo.'], [['vigencias' => '2026'], 'Seleccione el periodo.']] as [$input, $message]) {
            try {
                RelativeVariationsRequest::criteria($input, $this->periods());
                $this->fail('Accepted '.json_encode($input));
            } catch (InvalidArgumentException $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }

    public function test_the_fiscal_years_are_the_users_and_the_two_before_or_this_years(): void
    {
        $today = new DateTimeImmutable('2026-12-11');

        $this->assertSame([2025, 2024, 2023], RelativeVariationsRequest::fiscalYears('2025', $today));
        $this->assertSame([2026, 2025, 2024], RelativeVariationsRequest::fiscalYears('', $today));
    }

    public function test_a_note_needs_an_account_a_text_that_fits_and_a_balance(): void
    {
        $this->assertSame(['account' => '111005001', 'text' => "Texto d'Or", 'balance' => 12.35], RelativeVariationsRequest::note(['cuenta' => '111005001', 'nota' => "Texto d'Or", 'saldo' => '12.345']));
        foreach ([['cuenta' => '0111', 'saldo' => '1'], ['cuenta' => '1', 'nota' => str_repeat('a', 901), 'saldo' => '1'], ['cuenta' => '1', 'saldo' => 'x']] as $input) {
            try {
                RelativeVariationsRequest::note($input);
                $this->fail('Accepted '.json_encode($input));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * @return list<ReportingPeriod>
     */
    private function periods(): array
    {
        return [new ReportingPeriod(1, '10103', 'Ene-Mar'), new ReportingPeriod(2, '10406', 'Abr-Jun')];
    }
}
