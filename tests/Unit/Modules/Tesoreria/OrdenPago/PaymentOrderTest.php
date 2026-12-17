<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OrdenPago;

use Modules\Tesoreria\OrdenPago\PaymentOrder;
use PHPUnit\Framework\TestCase;

final class PaymentOrderTest extends TestCase
{
    public function test_an_entry_with_more_debit_shows_only_the_debit(): void
    {
        $this->assertSame(['debit' => 500.0, 'credit' => 0.0], PaymentOrder::entrySide(500.0, 200.0));
    }

    public function test_an_entry_with_more_credit_shows_only_the_credit(): void
    {
        $this->assertSame(['debit' => 0.0, 'credit' => 700.0], PaymentOrder::entrySide(200.0, 700.0));
    }

    public function test_a_balanced_entry_shows_the_debit(): void
    {
        $this->assertSame(['debit' => 300.0, 'credit' => 0.0], PaymentOrder::entrySide(300.0, 300.0));
    }

    public function test_sides_are_compared_after_rounding_to_cents(): void
    {
        $this->assertSame(['debit' => 100.004, 'credit' => 0.0], PaymentOrder::entrySide(100.004, 100.001));
    }

    public function test_it_totals_the_accounting_entries(): void
    {
        $order = new PaymentOrder('1', '', '2026', '1', 0.0, 0.0, accountingEntries: [
            ['account' => '1', 'name' => '', 'detail' => '', ...PaymentOrder::entrySide(100.0, 0.0)],
            ['account' => '2', 'name' => '', 'detail' => '', ...PaymentOrder::entrySide(0.0, 60.0)],
            ['account' => '3', 'name' => '', 'detail' => '', ...PaymentOrder::entrySide(0.0, 40.0)],
        ]);

        $this->assertSame(100.0, $order->debitTotal());
        $this->assertSame(100.0, $order->creditTotal());
    }

    public function test_it_reads_the_status(): void
    {
        $active = new PaymentOrder('1', '', '2026', '1', 0.0, 0.0);
        $voided = new PaymentOrder('1', '', '2026', '1', 0.0, 0.0, status: 'N');
        $reversed = new PaymentOrder('1', '', '2026', '1', 0.0, 0.0, status: 'R');

        $this->assertFalse($active->isVoided());
        $this->assertFalse($active->isReversed());
        $this->assertTrue($voided->isVoided());
        $this->assertTrue($reversed->isReversed());
    }
}
