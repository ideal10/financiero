<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Modules\Contabilidad\ComprobanteReportCriteria;
use Modules\Contabilidad\ComprobanteReportRequest;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ComprobanteReportRequestTest extends TestCase
{
    public function test_it_reads_every_filter(): void
    {
        $criteria = ComprobanteReportRequest::criteria(['fecha' => ' 2026-01-01 ', 'fecha2' => '2026-01-31', 'tipocomprobante' => '5']);

        $this->assertSame(['2026-01-01', '2026-01-31', '5'], [$criteria->dateFrom, $criteria->dateTo, $criteria->voucherType]);
    }

    public function test_blank_dates_take_the_legacy_defaults(): void
    {
        $criteria = ComprobanteReportRequest::criteria(['fecha' => '', 'tipocomprobante' => ['5']], new DateTimeImmutable('2026-07-15'));

        $this->assertSame(['2026-01-01', '2026-07-15', ''], [$criteria->dateFrom, $criteria->dateTo, $criteria->voucherType]);
    }

    public function test_the_dates_must_be_real(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las fechas no son válidas.');

        ComprobanteReportRequest::criteria(['fecha' => '2026-02-30', 'fecha2' => '2026-03-31']);
    }

    public function test_the_voucher_type_must_be_a_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El tipo de comprobante no es válido.');

        ComprobanteReportRequest::criteria(['fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'tipocomprobante' => "5' OR '1"]);
    }

    public function test_the_criteria_refuse_what_the_request_would_not_give(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ComprobanteReportCriteria('01/01/2026', '2026-01-31');
    }
}
