<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\MovimientosPeriodo;

use Modules\Contabilidad\MovimientosPeriodo\PeriodMovementsRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PeriodMovementsRequestTest extends TestCase
{
    public function test_it_reads_every_filter(): void
    {
        $criteria = PeriodMovementsRequest::criteria(['fecha' => ' 2026-01-01 ', 'fecha2' => '2026-01-31', 'tipocomprobante' => '05']);

        $this->assertSame(['2026-01-01', '2026-01-31', '05'], [$criteria->dateFrom, $criteria->dateTo, $criteria->voucherType]);
    }

    public function test_the_voucher_type_is_optional(): void
    {
        $this->assertSame('', PeriodMovementsRequest::criteria(['fecha' => '2026-01-01', 'fecha2' => '2026-01-31'])->voucherType);
    }

    public function test_the_dates_are_required(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Falta información para poder generar el auxiliar: revise las fechas.');

        PeriodMovementsRequest::criteria(['fecha' => '', 'fecha2' => '2026-01-31']);
    }

    public function test_the_dates_must_be_real(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PeriodMovementsRequest::criteria(['fecha' => '2026-02-30', 'fecha2' => '2026-03-31']);
    }

    public function test_the_voucher_type_must_be_a_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El tipo de comprobante no es válido.');

        PeriodMovementsRequest::criteria(['fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'tipocomprobante' => "5'"]);
    }
}
