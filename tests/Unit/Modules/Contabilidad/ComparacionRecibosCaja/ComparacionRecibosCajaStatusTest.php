<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionRecibosCaja;

use Modules\Contabilidad\ComparacionRecibosCaja\ComparacionRecibosCajaStatus;
use Modules\Contabilidad\ComparacionRecibosCaja\ComparacionRecibosCajaSource;
use PHPUnit\Framework\TestCase;

final class ComparacionRecibosCajaStatusTest extends TestCase
{
    public function test_the_legacy_rule_of_the_cash_receipt_colour(): void
    {
        $source = ComparacionRecibosCajaSource::CashReceipt;

        $this->assertSame(ComparacionRecibosCajaStatus::Matching, ComparacionRecibosCajaStatus::resolve($source, 'S', true, 0.0));
        $this->assertSame(ComparacionRecibosCajaStatus::Difference, ComparacionRecibosCajaStatus::resolve($source, 'S', true, -5.0));
        $this->assertSame(ComparacionRecibosCajaStatus::Annulled, ComparacionRecibosCajaStatus::resolve($source, 'N', true, 0.0));
        $this->assertSame(ComparacionRecibosCajaStatus::Annulled, ComparacionRecibosCajaStatus::resolve($source, 'S', false, 0.0));
        $this->assertSame(ComparacionRecibosCajaStatus::Annulled, ComparacionRecibosCajaStatus::resolve($source, 'N', false, 5.0));
        $this->assertSame(ComparacionRecibosCajaStatus::Matching, ComparacionRecibosCajaStatus::resolve($source, 'R', true, 0.0));
    }

    public function test_the_legacy_rule_of_the_public_services_colour(): void
    {
        $source = ComparacionRecibosCajaSource::PublicServiceReceipt;

        $this->assertSame(ComparacionRecibosCajaStatus::Matching, ComparacionRecibosCajaStatus::resolve($source, 'S', true, 0.0));
        $this->assertSame(ComparacionRecibosCajaStatus::Matching, ComparacionRecibosCajaStatus::resolve($source, 'N', false, 0.0));
        $this->assertSame(ComparacionRecibosCajaStatus::Difference, ComparacionRecibosCajaStatus::resolve($source, 'S', true, 5.0));
        $this->assertSame(ComparacionRecibosCajaStatus::Difference, ComparacionRecibosCajaStatus::resolve($source, 'N', false, 5.0));
        $this->assertSame(ComparacionRecibosCajaStatus::StatusMismatch, ComparacionRecibosCajaStatus::resolve($source, 'S', false, 0.0));
        $this->assertSame(ComparacionRecibosCajaStatus::StatusMismatch, ComparacionRecibosCajaStatus::resolve($source, 'N', true, 5.0));
        $this->assertSame(ComparacionRecibosCajaStatus::StatusMismatch, ComparacionRecibosCajaStatus::resolve($source, 'R', true, 0.0));
    }

    public function test_the_labels_and_colours_and_the_legend_of_each_source(): void
    {
        $this->assertSame(['', 'Diferencias', 'Anulado', 'Estado distinto'], array_map(fn (ComparacionRecibosCajaStatus $status): string => $status->label(), ComparacionRecibosCajaStatus::cases()));
        $this->assertSame(['', 'warning', 'danger', 'info'], array_map(fn (ComparacionRecibosCajaStatus $status): string => $status->tone(), ComparacionRecibosCajaStatus::cases()));
        $this->assertSame(
            [['Diferencias', 'Anulado'], ['Diferencias', 'Estado distinto']],
            array_map(fn (ComparacionRecibosCajaSource $source): array => array_map(fn (ComparacionRecibosCajaStatus $status): string => $status->label(), $source->statuses()), ComparacionRecibosCajaSource::cases()),
        );
    }

    public function test_every_source_has_its_voucher_type_route_and_double_click_type(): void
    {
        $this->assertSame(['5', '30'], array_map(fn (ComparacionRecibosCajaSource $source): string => $source->voucherType(), ComparacionRecibosCajaSource::cases()));
        $this->assertSame(['5', '5'], array_map(fn (ComparacionRecibosCajaSource $source): string => $source->openedVoucherType(), ComparacionRecibosCajaSource::cases()));
        $this->assertSame(
            ['comparar-recibos-caja', 'comparar-recaudo-servicios-publicos'],
            array_map(fn (ComparacionRecibosCajaSource $source): string => $source->routeSegment(), ComparacionRecibosCajaSource::cases()),
        );
        $this->assertSame([false, true], array_map(fn (ComparacionRecibosCajaSource $source): bool => $source->hasAnnulledText(), ComparacionRecibosCajaSource::cases()));
        $this->assertSame(ComparacionRecibosCajaSource::PublicServiceReceipt, ComparacionRecibosCajaSource::tryFrom('servicios-publicos'));
        $this->assertNull(ComparacionRecibosCajaSource::tryFrom('x'));
    }
}
