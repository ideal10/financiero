<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\RazonabilidadSaldos;

use Modules\Contabilidad\RazonabilidadSaldos\BalanceReasonablenessRequest;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BalanceReasonablenessRequestTest extends TestCase
{
    public function test_it_reads_every_filter(): void
    {
        $criteria = BalanceReasonablenessRequest::criteria(['fecha' => ' 2026-01-01 ', 'fecha2' => '2026-01-31', 'cc' => '07']);

        $this->assertSame(['2026-01-01', '2026-01-31', '07'], [$criteria->dateFrom, $criteria->dateTo, $criteria->costCenter]);
    }

    public function test_blank_dates_take_the_legacy_defaults(): void
    {
        $criteria = BalanceReasonablenessRequest::criteria(['fecha' => '', 'cc' => ''], new DateTimeImmutable('2026-07-15'));

        $this->assertSame(['2026-01-01', '2026-07-15', ''], [$criteria->dateFrom, $criteria->dateTo, $criteria->costCenter]);
    }

    public function test_the_dates_must_be_real(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las fechas no son válidas.');

        BalanceReasonablenessRequest::criteria(['fecha' => '2026-02-30', 'fecha2' => '2026-03-31']);
    }

    public function test_the_cost_center_must_be_a_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El centro de costo no es válido.');

        BalanceReasonablenessRequest::criteria(['fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'cc' => '%']);
    }
}
