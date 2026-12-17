<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionDocumentoOrigen;

use Modules\Contabilidad\ComparacionDocumentoOrigen\SourceDocumentComparisonEntry;
use Modules\Contabilidad\ComparacionDocumentoOrigen\SourceDocumentComparisonStatus;
use Modules\Contabilidad\ComparacionDocumentoOrigen\SourceDocumentSource;
use PHPUnit\Framework\TestCase;

final class SourceDocumentSourceTest extends TestCase
{
    public function test_every_source_has_its_own_route_and_file_name(): void
    {
        $this->assertSame(
            ['comparar-liquidacion-ingresos', 'comparar-liquidacion-ingresos-recibos', 'comparar-obligacion-egresos', 'comparar-egresos-obligacion', 'comparar-nomina-egresos-hasta-2025', 'comparar-nomina-egresos'],
            array_map(fn (SourceDocumentSource $source): string => $source->routeSegment(), SourceDocumentSource::cases()),
        );
        $this->assertSame('comparar_nomina_egresos_hasta_2025.xlsx', SourceDocumentSource::PayrollDisbursementUntil2025->fileName());
    }

    public function test_the_groups_are_the_legacy_ones(): void
    {
        $this->assertSame(['1' => [28, 14], '2' => [26, 25]], array_map(fn (array $group): array => $group['types'], SourceDocumentSource::IncomeSettlement->groups()));
        $this->assertSame(['1' => [1, 5], '2' => [3, 5], '3' => [2, 5]], array_map(fn (array $group): array => $group['types'], SourceDocumentSource::IncomeSettlementReceipt->groups()));
        $this->assertSame(['1' => [11, 6]], array_map(fn (array $group): array => $group['types'], SourceDocumentSource::PayableDisbursement->groups()));
        $this->assertSame(['1' => [11, 6]], array_map(fn (array $group): array => $group['types'], SourceDocumentSource::DisbursementPayable->groups()));
        $this->assertSame([], SourceDocumentSource::PayrollDisbursement->groups());
        $this->assertSame([], SourceDocumentSource::PayrollDisbursementUntil2025->groups());
    }

    public function test_only_the_payroll_screens_have_balances_and_a_legend(): void
    {
        foreach (SourceDocumentSource::cases() as $source) {
            $this->assertSame($source->isPayroll(), $source->hasBalances());
            $this->assertSame($source->isPayroll() ? [SourceDocumentComparisonStatus::OtherType] : [], $source->statuses());
        }
    }

    public function test_the_status_marks_the_payroll_types_other_than_4_and_17(): void
    {
        $this->assertSame(
            [SourceDocumentComparisonStatus::Matching, SourceDocumentComparisonStatus::Matching, SourceDocumentComparisonStatus::OtherType],
            [SourceDocumentComparisonStatus::forPayrollType(4), SourceDocumentComparisonStatus::forPayrollType(17), SourceDocumentComparisonStatus::forPayrollType(5)],
        );
        $this->assertSame(['Otro tipo', 'purple'], [SourceDocumentComparisonStatus::OtherType->label(), SourceDocumentComparisonStatus::OtherType->colour()]);
    }

    public function test_the_entry_formats_a_date_and_leaves_what_is_not_one(): void
    {
        $this->assertSame(['05/03/2026', 'nunca'], [SourceDocumentComparisonEntry::displayDate('2026-03-05'), SourceDocumentComparisonEntry::displayDate('nunca')]);
    }
}
