<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionRecibosCaja;

use Modules\Contabilidad\ComparacionRecibosCaja\CashReceiptVoucherComparisonStatus;
use Modules\Contabilidad\ComparacionRecibosCaja\CashReceiptVoucherSource;
use PHPUnit\Framework\TestCase;

final class CashReceiptVoucherComparisonStatusTest extends TestCase
{
    public function test_the_legacy_rule_of_the_cash_receipt_colour(): void
    {
        $source = CashReceiptVoucherSource::CashReceipt;

        $this->assertSame(CashReceiptVoucherComparisonStatus::Matching, CashReceiptVoucherComparisonStatus::resolve($source, 'S', true, 0.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::Difference, CashReceiptVoucherComparisonStatus::resolve($source, 'S', true, -5.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::Annulled, CashReceiptVoucherComparisonStatus::resolve($source, 'N', true, 0.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::Annulled, CashReceiptVoucherComparisonStatus::resolve($source, 'S', false, 0.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::Annulled, CashReceiptVoucherComparisonStatus::resolve($source, 'N', false, 5.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::Matching, CashReceiptVoucherComparisonStatus::resolve($source, 'R', true, 0.0));
    }

    public function test_the_legacy_rule_of_the_public_services_colour(): void
    {
        $source = CashReceiptVoucherSource::PublicServiceReceipt;

        $this->assertSame(CashReceiptVoucherComparisonStatus::Matching, CashReceiptVoucherComparisonStatus::resolve($source, 'S', true, 0.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::Matching, CashReceiptVoucherComparisonStatus::resolve($source, 'N', false, 0.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::Difference, CashReceiptVoucherComparisonStatus::resolve($source, 'S', true, 5.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::Difference, CashReceiptVoucherComparisonStatus::resolve($source, 'N', false, 5.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::StatusMismatch, CashReceiptVoucherComparisonStatus::resolve($source, 'S', false, 0.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::StatusMismatch, CashReceiptVoucherComparisonStatus::resolve($source, 'N', true, 5.0));
        $this->assertSame(CashReceiptVoucherComparisonStatus::StatusMismatch, CashReceiptVoucherComparisonStatus::resolve($source, 'R', true, 0.0));
    }

    public function test_the_labels_and_colours_and_the_legend_of_each_source(): void
    {
        $this->assertSame(['', 'Diferencias', 'Anulado', 'Estado distinto'], array_map(fn (CashReceiptVoucherComparisonStatus $status): string => $status->label(), CashReceiptVoucherComparisonStatus::cases()));
        $this->assertSame(['', 'amber', 'red', 'purple'], array_map(fn (CashReceiptVoucherComparisonStatus $status): string => $status->colour(), CashReceiptVoucherComparisonStatus::cases()));
        $this->assertSame(
            [['Diferencias', 'Anulado'], ['Diferencias', 'Estado distinto']],
            array_map(fn (CashReceiptVoucherSource $source): array => array_map(fn (CashReceiptVoucherComparisonStatus $status): string => $status->label(), $source->statuses()), CashReceiptVoucherSource::cases()),
        );
    }

    public function test_every_source_has_its_voucher_type_route_and_double_click_type(): void
    {
        $this->assertSame(['5', '30'], array_map(fn (CashReceiptVoucherSource $source): string => $source->voucherType(), CashReceiptVoucherSource::cases()));
        $this->assertSame(['5', '5'], array_map(fn (CashReceiptVoucherSource $source): string => $source->openedVoucherType(), CashReceiptVoucherSource::cases()));
        $this->assertSame(
            ['comparar-recibos-caja', 'comparar-recaudo-servicios-publicos'],
            array_map(fn (CashReceiptVoucherSource $source): string => $source->routeSegment(), CashReceiptVoucherSource::cases()),
        );
        $this->assertSame([false, true], array_map(fn (CashReceiptVoucherSource $source): bool => $source->hasAnnulledText(), CashReceiptVoucherSource::cases()));
        $this->assertSame(CashReceiptVoucherSource::PublicServiceReceipt, CashReceiptVoucherSource::tryFrom('servicios-publicos'));
        $this->assertNull(CashReceiptVoucherSource::tryFrom('x'));
    }
}
