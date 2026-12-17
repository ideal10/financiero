<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionDocumentoOrigen;

use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenRequest;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenSource;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ComparacionDocumentoOrigenRequestTest extends TestCase
{
    public function test_the_filters_are_read_as_posted(): void
    {
        $criteria = ComparacionDocumentoOrigenRequest::criteria(
            ['fecha' => '2026-01-01', 'fecha2' => '2026-03-31', 'cuenta' => ' 111005001 ', 'agrupado' => '1', 'tipoB' => '2'],
            ComparacionDocumentoOrigenSource::IncomeSettlementReceipt,
        );

        $this->assertSame(['2026-01-01', '2026-03-31', '111005001', true, '2'], [$criteria->dateFrom, $criteria->dateTo, $criteria->account, $criteria->grouped, $criteria->group]);
    }

    public function test_blank_dates_take_the_legacy_default_and_the_type_the_first_group(): void
    {
        $criteria = ComparacionDocumentoOrigenRequest::criteria(['cuenta' => '1110'], ComparacionDocumentoOrigenSource::IncomeSettlement, new DateTimeImmutable('2026-12-12'));

        $this->assertSame(['2026-01-01', '2026-12-12', false, '1'], [$criteria->dateFrom, $criteria->dateTo, $criteria->grouped, $criteria->group]);
    }

    public function test_the_payroll_screens_have_no_type(): void
    {
        $criteria = ComparacionDocumentoOrigenRequest::criteria(['cuenta' => '1110', 'tipoB' => '7'], ComparacionDocumentoOrigenSource::PayrollDisbursement);

        $this->assertSame('', $criteria->group);
    }

    public function test_an_inverted_period_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La Fecha Inicial no puede ser mayor a la Fecha Final');

        ComparacionDocumentoOrigenRequest::criteria(['fecha' => '2026-03-31', 'fecha2' => '2026-03-01'], ComparacionDocumentoOrigenSource::PayableDisbursement);
    }

    public function test_a_date_that_does_not_exist_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ComparacionDocumentoOrigenRequest::criteria(['fecha' => '2026-02-30', 'fecha2' => '2026-03-01'], ComparacionDocumentoOrigenSource::PayableDisbursement);
    }

    public function test_a_type_that_is_not_a_group_of_the_source_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El tipo no es válido.');

        ComparacionDocumentoOrigenRequest::criteria(['tipoB' => '3'], ComparacionDocumentoOrigenSource::IncomeSettlement);
    }
}
