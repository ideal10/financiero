<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\PlazoContrato;
use PHPUnit\Framework\TestCase;

final class PlazoContratoTest extends TestCase
{
    public function test_the_term_ends_the_day_before_the_months_and_days_run_out(): void
    {
        $this->assertSame('2026-06-14', PlazoContrato::endDate('2026-03-15', 3, 0));
        $this->assertSame('2026-06-24', PlazoContrato::endDate('2026-03-15', 3, 10));
        $this->assertSame('2026-03-24', PlazoContrato::endDate('2026-03-15', 0, 10));
    }

    public function test_a_fraction_of_a_month_counts_as_its_share_of_30_44_days(): void
    {
        $this->assertSame('2026-09-29', PlazoContrato::endDate('2026-03-15', 6.5, 0));
    }

    public function test_a_day_the_month_lacks_rolls_into_the_next_month(): void
    {
        $this->assertSame('2026-03-02', PlazoContrato::endDate('2026-01-31', 1, 0));
    }

    public function test_a_start_on_the_first_of_a_month_ends_on_the_last_day_of_the_term(): void
    {
        $this->assertSame('2026-03-31', PlazoContrato::endDate('2026-03-01', 1, 0));
    }

    public function test_an_empty_term_ends_the_day_before_it_starts(): void
    {
        $this->assertSame('2026-03-14', PlazoContrato::endDate('2026-03-15', 0, 0));
    }

    public function test_a_start_that_is_not_a_date_has_no_end(): void
    {
        $this->assertNull(PlazoContrato::endDate('2026-02-30', 1, 0));
        $this->assertNull(PlazoContrato::endDate('', 1, 0));
    }
}
