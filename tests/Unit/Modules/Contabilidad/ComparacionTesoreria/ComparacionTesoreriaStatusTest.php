<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionTesoreria;

use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaStatus;
use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaSource;
use PHPUnit\Framework\TestCase;

final class ComparacionTesoreriaStatusTest extends TestCase
{
    public function test_the_legacy_rule_of_the_row_colour(): void
    {
        $this->assertSame(ComparacionTesoreriaStatus::Matching, ComparacionTesoreriaStatus::resolve('S', true, 0.0));
        $this->assertSame(ComparacionTesoreriaStatus::Difference, ComparacionTesoreriaStatus::resolve('S', true, -5.0));
        $this->assertSame(ComparacionTesoreriaStatus::Annulled, ComparacionTesoreriaStatus::resolve('N', false, 0.0));
        $this->assertSame(ComparacionTesoreriaStatus::StatusMismatch, ComparacionTesoreriaStatus::resolve('N', false, 5.0));
        $this->assertSame(ComparacionTesoreriaStatus::StatusMismatch, ComparacionTesoreriaStatus::resolve('S', false, 0.0));
        $this->assertSame(ComparacionTesoreriaStatus::StatusMismatch, ComparacionTesoreriaStatus::resolve('N', true, 0.0));
        $this->assertSame(ComparacionTesoreriaStatus::StatusMismatch, ComparacionTesoreriaStatus::resolve('R', true, 0.0));
    }

    public function test_the_labels_are_blank_only_for_the_rows_that_match(): void
    {
        $this->assertSame(['', 'Diferencias', 'Anulado', 'Estado distinto'], array_map(
            fn (ComparacionTesoreriaStatus $status): string => $status->label(),
            ComparacionTesoreriaStatus::cases(),
        ));
    }

    public function test_every_source_has_its_voucher_type_and_route(): void
    {
        $this->assertSame(['10', '12', '15'], array_map(fn (ComparacionTesoreriaSource $source): string => $source->voucherType(), ComparacionTesoreriaSource::cases()));
        $this->assertSame(
            ['comparar-traslados-bancarios', 'comparar-recaudo-terceros', 'comparar-otros-egresos'],
            array_map(fn (ComparacionTesoreriaSource $source): string => $source->routeSegment(), ComparacionTesoreriaSource::cases()),
        );
        $this->assertSame(ComparacionTesoreriaSource::OtherDisbursement, ComparacionTesoreriaSource::tryFrom('otros-egresos'));
        $this->assertNull(ComparacionTesoreriaSource::tryFrom('x'));
    }
}
