<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\AdicionIngreso;
use Modules\Tesoreria\Reservas\ReservaCatalog;
use PHPUnit\Framework\TestCase;

final class ReservaCatalogTest extends TestCase
{
    use ReserveTables;

    public function test_only_the_year_s_agreements_with_an_addition_are_offered_whatever_their_state(): void
    {
        $this->reserveDatabase();

        $this->assertSame([['id' => 5, 'number' => '3', 'name' => 'ACUERDO 003 DE 2026']], $this->catalog()->agreements('2026'));
        $this->assertSame([['id' => 7, 'number' => '1', 'name' => 'ACUERDO 001 DE 2025']], $this->catalog()->agreements('2025'));
        $this->assertTrue($this->catalog()->offersAgreement(5, '2026'));
        $this->assertFalse($this->catalog()->offersAgreement(5, '2025'));
        $this->assertFalse($this->catalog()->offersAgreement(6, '2026'));
    }

    public function test_only_open_years_are_offered(): void
    {
        $this->reserveDatabase();

        $this->assertSame(['2025', '2026'], $this->catalog()->fiscalYears());
    }

    public function test_the_next_number_follows_the_highest(): void
    {
        $con = $this->reserveDatabase();

        $this->assertSame(1, $this->catalog()->nextNumber());
        $this->savedReserve($con);
        $this->savedReserve($con);
        $this->assertSame(3, $this->catalog()->nextNumber());
    }

    public function test_the_income_lines_are_the_income_additions_of_the_year_even_annulled(): void
    {
        $this->reserveDatabase();

        $lines = $this->catalog()->incomeLines(5, '2026');

        $this->assertSame([1, 3], array_map(fn (AdicionIngreso $line): int => $line->id, $lines));
        $this->assertSame(
            ['id' => 1, 'account' => '1.1.01', 'source' => '1.2.1', 'expense_validity' => '1', 'payment_method' => 'CSF', 'value' => 600.0],
            $lines[0]->toArray(),
        );
        $this->assertSame([4], array_map(fn (AdicionIngreso $line): int => $line->id, $this->catalog()->incomeLines(5, '2025')));
    }

    private function catalog(): ReservaCatalog
    {
        return new ReservaCatalog($this->throwawayConnection());
    }
}
