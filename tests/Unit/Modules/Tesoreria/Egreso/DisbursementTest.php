<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Egreso\Disbursement;
use PHPUnit\Framework\TestCase;

final class DisbursementTest extends TestCase
{
    public function test_an_entry_nets_to_the_debit_side_when_debits_exceed_credits(): void
    {
        $this->assertSame(['debit' => 700.0, 'credit' => 0.0], Disbursement::netEntry(1000.0, 300.0));
    }

    public function test_an_entry_nets_to_the_credit_side_when_credits_exceed_debits(): void
    {
        $this->assertSame(['debit' => 0.0, 'credit' => 250.5], Disbursement::netEntry(100.0, 350.5));
    }

    public function test_a_balanced_entry_nets_to_zero_on_the_debit_side(): void
    {
        $this->assertSame(['debit' => 0.0, 'credit' => 0.0], Disbursement::netEntry(500.004, 500.0));
    }

    public function test_it_totals_the_accounting_entries(): void
    {
        $disbursement = new Disbursement('1', '01/01/2026', '2026', '10', 1000.0, 0.0, 1000.0, accountingEntries: [
            ['account' => '111006017', 'name' => 'Banco', 'detail' => 'Pago', 'debit' => 0.0, 'credit' => 1000.0],
            ['account' => '240102001', 'name' => 'Proyectos', 'detail' => 'Pago', 'debit' => 600.0, 'credit' => 0.0],
            ['account' => '240102002', 'name' => 'Servicios', 'detail' => 'Pago', 'debit' => 400.0, 'credit' => 0.0],
        ]);

        $this->assertSame(1000.0, $disbursement->debitTotal());
        $this->assertSame(1000.0, $disbursement->creditTotal());
    }
}
