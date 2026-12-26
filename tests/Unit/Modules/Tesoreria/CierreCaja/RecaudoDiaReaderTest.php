<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CierreCaja;

use Modules\Tesoreria\CierreCaja\RecaudoDiaReader;
use Modules\Tesoreria\CierreCaja\ReciboDia;
use PHPUnit\Framework\TestCase;

final class RecaudoDiaReaderTest extends TestCase
{
    use ClosingTables;

    public function test_it_adds_the_three_sources_by_where_the_money_came_in(): void
    {
        $day = (new RecaudoDiaReader($this->closingDatabase()))->read(self::DAY);

        $this->assertSame(2400.0, $day->total());
        $this->assertSame(1300.0, $day->total(isCash: true));
        $this->assertSame(1100.0, $day->total(isCash: false));
        $this->assertSame([1000.0, 500.0, 900.0], [$day->total(ReciboDia::PROPERTY_TAX), $day->total(ReciboDia::INDUSTRY_AND_COMMERCE), $day->total(ReciboDia::OTHER)]);
        $this->assertSame([5, 1, 10, 11, 12, 14], array_column($day->receipts, 'number'));
        $this->assertSame([10, 14], [$day->firstReceipt, $day->lastReceipt]);
        $this->assertSame('RENDIMIENTOS', $day->receipts[0]->concept);
    }

    public function test_annulled_receipts_and_the_one_paid_with_installments_do_not_add(): void
    {
        $day = (new RecaudoDiaReader($this->closingDatabase()))->read(self::DAY);

        $this->assertSame([13], array_column($day->annulled, 'number'));
        $this->assertSame([14], array_column(array_values(array_filter($day->receipts, static fn (ReciboDia $receipt): bool => ! $receipt->isCounted)), 'number'));
    }

    public function test_the_incomes_add_up_to_the_total(): void
    {
        $incomes = (new RecaudoDiaReader($this->closingDatabase()))->read(self::DAY)->incomes();

        $this->assertSame(2400.0, array_sum(array_column($incomes, 'value')));
        $this->assertSame([
            '15' => 450.0, 'ABONO' => 400.0, '01-01' => 711.0, '01-02' => 89.0, '01-03' => 100.0, '01-PO2' => 100.0, '02-04' => 380.0, '02-05' => 60.0, '02-06' => 20.0, '02-OTR' => 40.0, '30' => 50.0,
        ], array_column($incomes, 'value', 'code'));
        // El ingreso 30 ya no está activo: conserva su nombre.
        $this->assertSame('IMPRESIÓN', array_column($incomes, 'name', 'code')['30']);
    }

    public function test_a_day_without_receipts(): void
    {
        $day = (new RecaudoDiaReader($this->closingDatabase()))->read('2026-01-01');

        $this->assertSame([[], [], 0.0, null], [$day->receipts, $day->incomes(), $day->total(), $day->firstReceipt]);
    }
}
