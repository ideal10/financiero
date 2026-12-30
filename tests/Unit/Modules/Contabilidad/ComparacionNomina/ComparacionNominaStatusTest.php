<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionNomina;

use Modules\Contabilidad\ComparacionNomina\ComparacionNominaStatus;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaSource;
use PHPUnit\Framework\TestCase;

final class ComparacionNominaStatusTest extends TestCase
{
    public function test_a_difference_of_a_cent_or_more_is_flagged(): void
    {
        $this->assertSame(ComparacionNominaStatus::Matching, ComparacionNominaStatus::resolve(0.0, ''));
        $this->assertSame(ComparacionNominaStatus::Matching, ComparacionNominaStatus::resolve(0.004, ''));
        $this->assertSame(ComparacionNominaStatus::Difference, ComparacionNominaStatus::resolve(0.01, ''));
        $this->assertSame(ComparacionNominaStatus::Difference, ComparacionNominaStatus::resolve(-0.01, 'Otro concepto'));
    }

    public function test_a_voucher_that_needs_no_posting_needs_a_difference_and_the_exact_text_at_the_start(): void
    {
        $concept = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE';

        $this->assertSame(ComparacionNominaStatus::NoPostingRequired, ComparacionNominaStatus::resolve(5.0, $concept.' por ajuste'));
        $this->assertSame(ComparacionNominaStatus::Matching, ComparacionNominaStatus::resolve(0.0, $concept));
        $this->assertSame(ComparacionNominaStatus::Difference, ComparacionNominaStatus::resolve(5.0, 'Ajuste: '.$concept));
        $this->assertSame(ComparacionNominaStatus::Difference, ComparacionNominaStatus::resolve(5.0, 'este documento no requiere causacion contable'));
    }

    public function test_every_status_has_its_label_and_colour(): void
    {
        $this->assertSame(['', 'Diferencias', 'Sin causación contable'], array_map(fn (ComparacionNominaStatus $status): string => $status->label(), ComparacionNominaStatus::cases()));
        $this->assertSame(['', 'warning', 'success'], array_map(fn (ComparacionNominaStatus $status): string => $status->tone(), ComparacionNominaStatus::cases()));
    }

    public function test_every_source_has_its_voucher_type_route_and_headings(): void
    {
        $sources = ComparacionNominaSource::cases();

        $this->assertSame(['4', '4', '17'], array_map(fn (ComparacionNominaSource $source): string => $source->voucherType(), $sources));
        $this->assertSame(
            ['comparar-liquidacion-nomina-hasta-2025', 'comparar-liquidacion-nomina-2026', 'comparar-egreso-nomina-2026'],
            array_map(fn (ComparacionNominaSource $source): string => $source->routeSegment(), $sources),
        );
        $this->assertSame(['Valor liquidación', 'Valor liquidación', 'Valor egreso'], array_map(fn (ComparacionNominaSource $source): string => $source->amountLabel(), $sources));
        $this->assertSame([false, true, true], array_map(fn (ComparacionNominaSource $source): bool => $source->hasStateFilter(), $sources));
        $this->assertSame([false, true, true], array_map(fn (ComparacionNominaSource $source): bool => $source->showsThirdParty(), $sources));
        $this->assertSame(ComparacionNominaSource::PayrollDisbursement2026, ComparacionNominaSource::tryFrom('egreso-nomina-2026'));
        $this->assertNull(ComparacionNominaSource::tryFrom('x'));
    }

    public function test_every_source_lists_the_two_statuses_in_its_legend(): void
    {
        foreach (ComparacionNominaSource::cases() as $source) {
            $this->assertSame(['Diferencias', 'Sin causación contable'], array_map(fn (ComparacionNominaStatus $status): string => $status->label(), $source->statuses()));
        }
    }
}
