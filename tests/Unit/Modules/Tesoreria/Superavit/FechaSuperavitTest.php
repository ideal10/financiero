<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\FechaSuperavit;
use PHPUnit\Framework\TestCase;

final class FechaSuperavitTest extends TestCase
{
    use SurplusTables;

    public function test_the_date_is_in_an_open_period_of_the_year_from_the_date_of_the_agreement(): void
    {
        $dates = $this->dates($this->surplusDatabase());
        $agreement = $this->catalog()->agreement(5);

        $this->assertSame('', $dates->refusal('2026-02-01', $agreement));
        $this->assertSame(FechaSuperavit::CLOSED, $dates->refusal('2025-12-31', $agreement));
        $this->assertSame('La fecha no puede ser anterior a la del acto administrativo (01/02/2026).', $dates->refusal('2026-01-31', $agreement));
        $this->assertSame('La fecha debe ser de 2026, la vigencia del acto administrativo.', $dates->refusal('2027-01-01', $agreement));
    }

    public function test_it_follows_the_order_of_the_active_ones_when_the_entity_restricts_dates(): void
    {
        $con = $this->surplusDatabase();
        $this->savedSurplus($con, date: '2026-03-10');
        $this->savedSurplus($con, date: '2026-05-10', status: 'N');
        $agreement = $this->catalog()->agreement(5);

        $this->assertSame('La fecha no puede ser anterior a la del superávit 1 (10/03/2026).', $this->dates($con)->refusal('2026-03-09', $agreement));
        $this->assertSame('', $this->dates($con)->refusal('2026-03-10', $agreement));

        $con->query("UPDATE configbasica SET restriccion_fechas = 'N'");
        $this->assertSame('', $this->dates($con)->refusal('2026-03-09', $agreement));
    }

    public function test_an_old_one_dated_before_its_agreement_keeps_its_date(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con, date: '2026-01-15');
        $agreement = $this->catalog()->agreement(5);

        $this->assertSame('', $this->dates($con)->refusal('2026-01-15', $agreement, $number, '2026-01-15'));
        $this->assertStringContainsString('anterior a la del acto', $this->dates($con)->refusal('2026-01-16', $agreement, $number, '2026-01-15'));
        $this->assertSame(FechaSuperavit::CLOSED, $this->dates($con)->refusal('2026-03-10', $agreement, $number, '2025-12-31'));
    }
}
