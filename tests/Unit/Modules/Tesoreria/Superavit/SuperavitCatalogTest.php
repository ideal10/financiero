<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\AdicionIngreso;
use Modules\Tesoreria\Superavit\SuperavitCatalog;
use PHPUnit\Framework\TestCase;

final class SuperavitCatalogTest extends TestCase
{
    use SurplusTables;

    public function test_only_agreements_with_an_addition_are_offered_whatever_their_state(): void
    {
        $this->surplusDatabase();

        $this->assertSame(
            [['id' => 5, 'number' => '3', 'name' => 'ACUERDO 003 DE 2026', 'fiscal_year' => '2026']],
            $this->catalog()->agreements(),
        );
        $this->assertSame('2026', $this->catalog()->agreementYear(5));
        $this->assertNull($this->catalog()->agreementYear(6));
    }

    public function test_only_open_years_are_offered(): void
    {
        $this->surplusDatabase();

        $this->assertSame(['2025', '2026'], $this->catalog()->fiscalYears());
    }

    public function test_the_income_lines_are_the_additions_of_the_year_starting_with_1_even_annulled(): void
    {
        $this->surplusDatabase();

        $lines = $this->catalog()->incomeLines(5, '2026');

        $this->assertSame([1, 3], array_map(fn (AdicionIngreso $line): int => $line->id, $lines));
        $this->assertSame(
            ['id' => 1, 'account' => '1.1.01', 'source' => '1.2.1', 'expense_validity' => '1', 'payment_method' => 'CSF', 'budget_section' => '16', 'classifier' => 'C1', 'value' => 600.0],
            $lines[0]->toArray(),
        );
        $this->assertSame([4], array_map(fn (AdicionIngreso $line): int => $line->id, $this->catalog()->incomeLines(5, '2025')));
    }

    private function catalog(): SuperavitCatalog
    {
        return new SuperavitCatalog($this->throwawayConnection());
    }
}
