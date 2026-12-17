<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Nomina;

use Modules\Tesoreria\Nomina\PayrollDisbursement;
use PHPUnit\Framework\TestCase;

final class PayrollDisbursementTest extends TestCase
{
    public function test_each_kind_has_its_voucher_title(): void
    {
        $this->assertSame('Comprobante empleado egreso de nómina', $this->disbursement(PayrollDisbursement::EMPLOYEES)->title());
        $this->assertSame('Comprobante planilla egreso de nómina', $this->disbursement(PayrollDisbursement::SOCIAL_SECURITY)->title());
        $this->assertSame('Comprobante descuentos egreso de nómina', $this->disbursement(PayrollDisbursement::DEDUCTIONS)->title());
        $this->assertSame('Comprobante egreso de nómina', $this->disbursement(9)->title());
    }

    public function test_it_reads_the_status(): void
    {
        $this->assertFalse($this->disbursement(1)->isVoided());
        $this->assertFalse($this->disbursement(1)->isReversed());
        $this->assertTrue($this->disbursement(1, 'N')->isVoided());
        $this->assertTrue($this->disbursement(1, 'R')->isReversed());
    }

    private function disbursement(int $kind, string $status = 'S'): PayrollDisbursement
    {
        return new PayrollDisbursement($kind, '7161', '25/11/2026', '2026', 100.0, status: $status);
    }
}
