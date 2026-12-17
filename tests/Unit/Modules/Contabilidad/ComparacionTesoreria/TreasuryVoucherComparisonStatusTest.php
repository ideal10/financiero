<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionTesoreria;

use Modules\Contabilidad\ComparacionTesoreria\TreasuryVoucherComparisonStatus;
use Modules\Contabilidad\ComparacionTesoreria\TreasuryVoucherSource;
use PHPUnit\Framework\TestCase;

final class TreasuryVoucherComparisonStatusTest extends TestCase
{
    public function test_the_legacy_rule_of_the_row_colour(): void
    {
        $this->assertSame(TreasuryVoucherComparisonStatus::Matching, TreasuryVoucherComparisonStatus::resolve('S', true, 0.0));
        $this->assertSame(TreasuryVoucherComparisonStatus::Difference, TreasuryVoucherComparisonStatus::resolve('S', true, -5.0));
        $this->assertSame(TreasuryVoucherComparisonStatus::Annulled, TreasuryVoucherComparisonStatus::resolve('N', false, 0.0));
        $this->assertSame(TreasuryVoucherComparisonStatus::StatusMismatch, TreasuryVoucherComparisonStatus::resolve('N', false, 5.0));
        $this->assertSame(TreasuryVoucherComparisonStatus::StatusMismatch, TreasuryVoucherComparisonStatus::resolve('S', false, 0.0));
        $this->assertSame(TreasuryVoucherComparisonStatus::StatusMismatch, TreasuryVoucherComparisonStatus::resolve('N', true, 0.0));
        $this->assertSame(TreasuryVoucherComparisonStatus::StatusMismatch, TreasuryVoucherComparisonStatus::resolve('R', true, 0.0));
    }

    public function test_the_labels_are_blank_only_for_the_rows_that_match(): void
    {
        $this->assertSame(['', 'Diferencias', 'Anulado', 'Estado distinto'], array_map(
            fn (TreasuryVoucherComparisonStatus $status): string => $status->label(),
            TreasuryVoucherComparisonStatus::cases(),
        ));
    }

    public function test_every_source_has_its_voucher_type_and_route(): void
    {
        $this->assertSame(['10', '12', '15'], array_map(fn (TreasuryVoucherSource $source): string => $source->voucherType(), TreasuryVoucherSource::cases()));
        $this->assertSame(
            ['comparar-traslados-bancarios', 'comparar-recaudo-terceros', 'comparar-otros-egresos'],
            array_map(fn (TreasuryVoucherSource $source): string => $source->routeSegment(), TreasuryVoucherSource::cases()),
        );
        $this->assertSame(TreasuryVoucherSource::OtherDisbursement, TreasuryVoucherSource::tryFrom('otros-egresos'));
        $this->assertNull(TreasuryVoucherSource::tryFrom('x'));
    }
}
