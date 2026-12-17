<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionNomina;

use Modules\Contabilidad\ComparacionNomina\PayrollVoucherComparisonStatus;
use Modules\Contabilidad\ComparacionNomina\PayrollVoucherSource;
use PHPUnit\Framework\TestCase;

final class PayrollVoucherComparisonStatusTest extends TestCase
{
    public function test_a_difference_of_a_cent_or_more_is_flagged(): void
    {
        $this->assertSame(PayrollVoucherComparisonStatus::Matching, PayrollVoucherComparisonStatus::resolve(0.0, ''));
        $this->assertSame(PayrollVoucherComparisonStatus::Matching, PayrollVoucherComparisonStatus::resolve(0.004, ''));
        $this->assertSame(PayrollVoucherComparisonStatus::Difference, PayrollVoucherComparisonStatus::resolve(0.01, ''));
        $this->assertSame(PayrollVoucherComparisonStatus::Difference, PayrollVoucherComparisonStatus::resolve(-0.01, 'Otro concepto'));
    }

    public function test_a_voucher_that_needs_no_posting_needs_a_difference_and_the_exact_text_at_the_start(): void
    {
        $concept = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE';

        $this->assertSame(PayrollVoucherComparisonStatus::NoPostingRequired, PayrollVoucherComparisonStatus::resolve(5.0, $concept.' por ajuste'));
        $this->assertSame(PayrollVoucherComparisonStatus::Matching, PayrollVoucherComparisonStatus::resolve(0.0, $concept));
        $this->assertSame(PayrollVoucherComparisonStatus::Difference, PayrollVoucherComparisonStatus::resolve(5.0, 'Ajuste: '.$concept));
        $this->assertSame(PayrollVoucherComparisonStatus::Difference, PayrollVoucherComparisonStatus::resolve(5.0, 'este documento no requiere causacion contable'));
    }

    public function test_every_status_has_its_label_and_colour(): void
    {
        $this->assertSame(['', 'Diferencias', 'Sin causación contable'], array_map(fn (PayrollVoucherComparisonStatus $status): string => $status->label(), PayrollVoucherComparisonStatus::cases()));
        $this->assertSame(['', 'amber', 'teal'], array_map(fn (PayrollVoucherComparisonStatus $status): string => $status->colour(), PayrollVoucherComparisonStatus::cases()));
    }

    public function test_every_source_has_its_voucher_type_route_and_headings(): void
    {
        $sources = PayrollVoucherSource::cases();

        $this->assertSame(['4', '4', '17'], array_map(fn (PayrollVoucherSource $source): string => $source->voucherType(), $sources));
        $this->assertSame(
            ['comparar-liquidacion-nomina-hasta-2025', 'comparar-liquidacion-nomina-2026', 'comparar-egreso-nomina-2026'],
            array_map(fn (PayrollVoucherSource $source): string => $source->routeSegment(), $sources),
        );
        $this->assertSame(['Valor liquidación', 'Valor liquidación', 'Valor egreso'], array_map(fn (PayrollVoucherSource $source): string => $source->amountLabel(), $sources));
        $this->assertSame([false, true, true], array_map(fn (PayrollVoucherSource $source): bool => $source->hasStateFilter(), $sources));
        $this->assertSame([false, true, true], array_map(fn (PayrollVoucherSource $source): bool => $source->showsThirdParty(), $sources));
        $this->assertSame(PayrollVoucherSource::PayrollDisbursement2026, PayrollVoucherSource::tryFrom('egreso-nomina-2026'));
        $this->assertNull(PayrollVoucherSource::tryFrom('x'));
    }

    public function test_every_source_lists_the_two_statuses_in_its_legend(): void
    {
        foreach (PayrollVoucherSource::cases() as $source) {
            $this->assertSame(['Diferencias', 'Sin causación contable'], array_map(fn (PayrollVoucherComparisonStatus $status): string => $status->label(), $source->statuses()));
        }
    }
}
