<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComprobantesSinContabilizacion;

use Modules\Contabilidad\ComprobantesSinContabilizacion\ComprobantesSinContabilizacionRequest;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ComprobantesSinContabilizacionRequestTest extends TestCase
{
    public function test_it_reads_every_filter(): void
    {
        $criteria = ComprobantesSinContabilizacionRequest::criteria(['fecha' => ' 2026-01-01 ', 'fecha2' => '2026-01-31', 'tipocomprobante' => '5', 'compcero' => 'S'], true);

        $this->assertSame(
            ['2026-01-01', '2026-01-31', '5', true, true],
            [$criteria->dateFrom, $criteria->dateTo, $criteria->voucherType, $criteria->zeroVouchers, $criteria->excludesReceipt916],
        );
    }

    public function test_blank_dates_take_the_legacy_defaults(): void
    {
        $criteria = ComprobantesSinContabilizacionRequest::criteria(['fecha' => '', 'tipocomprobante' => ''], today: new DateTimeImmutable('2026-07-15'));

        $this->assertSame(['2026-01-01', '2026-07-15', '', false, false], [$criteria->dateFrom, $criteria->dateTo, $criteria->voucherType, $criteria->zeroVouchers, $criteria->excludesReceipt916]);
    }

    public function test_only_s_asks_for_the_zero_vouchers(): void
    {
        $this->assertFalse(ComprobantesSinContabilizacionRequest::criteria(['compcero' => 'true'])->zeroVouchers);
    }

    public function test_the_dates_must_be_real(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las fechas no son válidas.');

        ComprobantesSinContabilizacionRequest::criteria(['fecha' => '2026-02-30', 'fecha2' => '2026-03-31']);
    }

    public function test_the_voucher_type_must_be_a_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El tipo de comprobante no es válido.');

        ComprobantesSinContabilizacionRequest::criteria(['fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'tipocomprobante' => "5' OR '1"]);
    }
}
