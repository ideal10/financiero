<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarTercero;

use Modules\Contabilidad\AuxiliarTercero\ThirdPartyMovementsRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ThirdPartyMovementsRequestTest extends TestCase
{
    public function test_it_reads_every_filter_and_the_users_fiscal_year(): void
    {
        $criteria = ThirdPartyMovementsRequest::criteria(['tercero' => ' 800 ', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'cc' => '02'], '2025');

        $this->assertSame(['800', '2026-01-01', '2026-01-31', '2025', '02'], [
            $criteria->thirdParty, $criteria->dateFrom, $criteria->dateTo, $criteria->fiscalYear, $criteria->costCenter,
        ]);
    }

    public function test_the_cost_center_is_optional(): void
    {
        $this->assertSame('', ThirdPartyMovementsRequest::criteria(['tercero' => '800', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31'], '')->costCenter);
    }

    public function test_the_third_party_is_required(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Falta información para poder generar el auxiliar: escoja el tercero.');

        ThirdPartyMovementsRequest::criteria(['tercero' => ' ', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31'], '2026');
    }

    public function test_the_dates_must_be_real(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Falta información para poder generar el auxiliar: revise las fechas.');

        ThirdPartyMovementsRequest::criteria(['tercero' => '800', 'fecha' => '2026-02-30', 'fecha2' => '2026-03-31'], '2026');
    }

    public function test_the_dates_must_be_y_m_d(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ThirdPartyMovementsRequest::criteria(['tercero' => '800', 'fecha' => '01/03/2026', 'fecha2' => '2026-03-31'], '2026');
    }
}
