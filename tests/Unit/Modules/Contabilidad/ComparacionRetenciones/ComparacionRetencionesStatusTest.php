<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionRetenciones;

use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesCriteria;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesMode;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesStatus;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ComparacionRetencionesStatusTest extends TestCase
{
    public function test_an_obligation_is_reversed_by_its_status(): void
    {
        $this->assertSame(ComparacionRetencionesStatus::Reversed, ComparacionRetencionesStatus::resolve(ComparacionRetencionesMode::Payable, 'R', 1, 2, 3, 4, 1));
        $this->assertSame(ComparacionRetencionesStatus::Matching, ComparacionRetencionesStatus::resolve(ComparacionRetencionesMode::Payable, 'S', 1, 1, 3, 3, 1));
    }

    public function test_an_obligation_differs_by_the_total_or_the_withholdings_without_rounding(): void
    {
        $this->assertSame(ComparacionRetencionesStatus::Difference, ComparacionRetencionesStatus::resolve(ComparacionRetencionesMode::Payable, 'S', 1, 1.001, 3, 3, 1));
        $this->assertSame(ComparacionRetencionesStatus::Difference, ComparacionRetencionesStatus::resolve(ComparacionRetencionesMode::Payable, 'S', 1, 1, 3, 3.001, 1));
    }

    public function test_the_payment_method_does_not_matter_to_an_obligation(): void
    {
        $this->assertSame(ComparacionRetencionesStatus::Difference, ComparacionRetencionesStatus::resolve(ComparacionRetencionesMode::Payable, 'S', 1, 2, 3, 3, 2));
    }

    public function test_a_disbursement_is_ssf_or_a_difference_by_the_payment_method_and_rounds_to_cents(): void
    {
        $resolve = fn (int|string $method, float $voucherTotal = 2.0): ComparacionRetencionesStatus => ComparacionRetencionesStatus::resolve(ComparacionRetencionesMode::Disbursement, '10', 1, $voucherTotal, 3, 3, $method);

        $this->assertSame(ComparacionRetencionesStatus::Difference, $resolve(1));
        $this->assertSame(ComparacionRetencionesStatus::Difference, $resolve('1'));
        $this->assertSame(ComparacionRetencionesStatus::WithoutFunds, $resolve(2));
        $this->assertSame(ComparacionRetencionesStatus::WithoutFunds, $resolve(0));
        $this->assertSame(ComparacionRetencionesStatus::Matching, $resolve(2, 1.004));
    }

    public function test_a_disbursement_is_reversed_only_when_its_marker_is_r(): void
    {
        $this->assertSame(ComparacionRetencionesStatus::Reversed, ComparacionRetencionesStatus::resolve(ComparacionRetencionesMode::Disbursement, 'R', 1, 2, 3, 4, 1));
    }

    public function test_every_mode_lists_only_the_statuses_it_can_produce(): void
    {
        $this->assertSame(['Reversado', 'Diferencias'], array_map(fn (ComparacionRetencionesStatus $status): string => $status->label(), ComparacionRetencionesMode::Payable->statuses()));
        $this->assertSame(['Diferencias', 'SSF'], array_map(fn (ComparacionRetencionesStatus $status): string => $status->label(), ComparacionRetencionesMode::Disbursement->statuses()));
        $this->assertSame(['orange', 'amber', 'teal'], [ComparacionRetencionesStatus::Reversed->colour(), ComparacionRetencionesStatus::Difference->colour(), ComparacionRetencionesStatus::WithoutFunds->colour()]);
    }

    public function test_the_entity_picks_the_mode_from_paying_through_payables(): void
    {
        $this->assertSame(ComparacionRetencionesMode::Payable, ComparacionRetencionesMode::forPayablePayments(true));
        $this->assertSame(ComparacionRetencionesMode::Disbursement, ComparacionRetencionesMode::forPayablePayments(false));
        $this->assertSame(['11', '6'], [ComparacionRetencionesMode::Payable->voucherType(), ComparacionRetencionesMode::Disbursement->voucherType()]);
    }

    public function test_the_period_must_be_made_of_y_m_d_dates(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ComparacionRetencionesCriteria('01/01/2026', '2026-03-31');
    }
}
