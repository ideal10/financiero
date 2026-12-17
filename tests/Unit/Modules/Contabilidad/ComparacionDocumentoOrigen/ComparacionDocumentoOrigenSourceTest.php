<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionDocumentoOrigen;

use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenEntry;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenStatus;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenSource;
use PHPUnit\Framework\TestCase;

final class ComparacionDocumentoOrigenSourceTest extends TestCase
{
    public function test_every_source_has_its_own_route_and_file_name(): void
    {
        $this->assertSame(
            ['comparar-liquidacion-ingresos', 'comparar-liquidacion-ingresos-recibos', 'comparar-obligacion-egresos', 'comparar-egresos-obligacion', 'comparar-nomina-egresos-hasta-2025', 'comparar-nomina-egresos'],
            array_map(fn (ComparacionDocumentoOrigenSource $source): string => $source->routeSegment(), ComparacionDocumentoOrigenSource::cases()),
        );
        $this->assertSame('comparar_nomina_egresos_hasta_2025.xlsx', ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025->fileName());
    }

    public function test_the_groups_are_the_legacy_ones(): void
    {
        $this->assertSame(['1' => [28, 14], '2' => [26, 25]], array_map(fn (array $group): array => $group['types'], ComparacionDocumentoOrigenSource::IncomeSettlement->groups()));
        $this->assertSame(['1' => [1, 5], '2' => [3, 5], '3' => [2, 5]], array_map(fn (array $group): array => $group['types'], ComparacionDocumentoOrigenSource::IncomeSettlementReceipt->groups()));
        $this->assertSame(['1' => [11, 6]], array_map(fn (array $group): array => $group['types'], ComparacionDocumentoOrigenSource::PayableDisbursement->groups()));
        $this->assertSame(['1' => [11, 6]], array_map(fn (array $group): array => $group['types'], ComparacionDocumentoOrigenSource::DisbursementPayable->groups()));
        $this->assertSame([], ComparacionDocumentoOrigenSource::PayrollDisbursement->groups());
        $this->assertSame([], ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025->groups());
    }

    public function test_only_the_payroll_screens_have_balances_and_a_legend(): void
    {
        foreach (ComparacionDocumentoOrigenSource::cases() as $source) {
            $this->assertSame($source->isPayroll(), $source->hasBalances());
            $this->assertSame($source->isPayroll() ? [ComparacionDocumentoOrigenStatus::OtherType] : [], $source->statuses());
        }
    }

    public function test_the_status_marks_the_payroll_types_other_than_4_and_17(): void
    {
        $this->assertSame(
            [ComparacionDocumentoOrigenStatus::Matching, ComparacionDocumentoOrigenStatus::Matching, ComparacionDocumentoOrigenStatus::OtherType],
            [ComparacionDocumentoOrigenStatus::forPayrollType(4), ComparacionDocumentoOrigenStatus::forPayrollType(17), ComparacionDocumentoOrigenStatus::forPayrollType(5)],
        );
        $this->assertSame(['Otro tipo', 'purple'], [ComparacionDocumentoOrigenStatus::OtherType->label(), ComparacionDocumentoOrigenStatus::OtherType->colour()]);
    }

    public function test_the_entry_formats_a_date_and_leaves_what_is_not_one(): void
    {
        $this->assertSame(['05/03/2026', 'nunca'], [ComparacionDocumentoOrigenEntry::displayDate('2026-03-05'), ComparacionDocumentoOrigenEntry::displayDate('nunca')]);
    }
}
