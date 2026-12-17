<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionIngresos;

use Modules\Contabilidad\ComparacionIngresos\IncomeVoucherComparisonStatus;
use Modules\Contabilidad\ComparacionIngresos\IncomeVoucherSource;
use PHPUnit\Framework\TestCase;

final class IncomeVoucherComparisonStatusTest extends TestCase
{
    public function test_internal_income_and_ica_withholdings_differ_from_a_cent(): void
    {
        foreach ([IncomeVoucherSource::InternalIncome, IncomeVoucherSource::IcaWithholding] as $source) {
            $this->assertSame(IncomeVoucherComparisonStatus::Matching, IncomeVoucherComparisonStatus::resolve($source, 0.0));
            $this->assertSame(IncomeVoucherComparisonStatus::Matching, IncomeVoucherComparisonStatus::resolve($source, 0.004));
            $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, 0.01));
            $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, -0.01));
        }
    }

    public function test_the_collections_to_classify_differ_from_100_either_way_and_the_difference_is_not_rounded(): void
    {
        $source = IncomeVoucherSource::UnclassifiedCollection;

        $this->assertSame(IncomeVoucherComparisonStatus::Matching, IncomeVoucherComparisonStatus::resolve($source, 99.99));
        $this->assertSame(IncomeVoucherComparisonStatus::Matching, IncomeVoucherComparisonStatus::resolve($source, -99.99));
        $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, 100.0));
        $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, -100.0));
    }

    public function test_the_collections_by_transfer_without_funds_have_their_status_whatever_the_difference(): void
    {
        $source = IncomeVoucherSource::TransferCollection;

        $this->assertSame(IncomeVoucherComparisonStatus::WithoutFunds, IncomeVoucherComparisonStatus::resolve($source, 0.0, 'SSF'));
        $this->assertSame(IncomeVoucherComparisonStatus::WithoutFunds, IncomeVoucherComparisonStatus::resolve($source, 5000.0, 'SSF'));
        $this->assertSame(IncomeVoucherComparisonStatus::Matching, IncomeVoucherComparisonStatus::resolve($source, 99.0, 'CSF'));
        $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, -100.0, 'CSF'));
    }

    public function test_the_other_collections_without_posting_need_a_difference(): void
    {
        $source = IncomeVoucherSource::OtherCollection;
        $concept = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE';

        $this->assertSame(IncomeVoucherComparisonStatus::NoPostingRequired, IncomeVoucherComparisonStatus::resolve($source, 5.0, null, $concept));
        $this->assertSame(IncomeVoucherComparisonStatus::Matching, IncomeVoucherComparisonStatus::resolve($source, 0.0, null, $concept));
        $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, 5.0, null, 'Otro concepto'));
        $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, 5.0, null, 'este documento no requiere causacion contable'));
    }

    public function test_the_liquidations_follow_the_rule_of_the_other_collections(): void
    {
        $concept = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE';

        foreach ([IncomeVoucherSource::InternalIncomeLiquidation, IncomeVoucherSource::TransferCollectionLiquidation] as $source) {
            $this->assertSame(IncomeVoucherComparisonStatus::Matching, IncomeVoucherComparisonStatus::resolve($source, 0.004, null, 'Otro'));
            $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, 0.01, null, 'Otro'));
            $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, -5.0, null, ''));
            $this->assertSame(IncomeVoucherComparisonStatus::NoPostingRequired, IncomeVoucherComparisonStatus::resolve($source, -5.0, null, $concept.' POR TRASLADO'));
            $this->assertSame(IncomeVoucherComparisonStatus::Matching, IncomeVoucherComparisonStatus::resolve($source, 0.0, null, $concept));
            $this->assertSame(IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::resolve($source, 5.0, null, 'Nota: '.$concept));
        }
    }

    public function test_every_status_has_its_label_and_colour_and_each_source_its_legend(): void
    {
        $this->assertSame(['', 'Diferencias', 'SSF', 'Sin causación contable'], array_map(fn (IncomeVoucherComparisonStatus $status): string => $status->label(), IncomeVoucherComparisonStatus::cases()));
        $this->assertSame(['', 'amber', 'teal', 'teal'], array_map(fn (IncomeVoucherComparisonStatus $status): string => $status->colour(), IncomeVoucherComparisonStatus::cases()));
        $this->assertSame(
            [['Diferencias'], ['Diferencias'], ['Diferencias', 'SSF'], ['Diferencias', 'Sin causación contable'], ['Diferencias'], ['Diferencias', 'Sin causación contable'], ['Diferencias', 'Sin causación contable']],
            array_map(fn (IncomeVoucherSource $source): array => array_map(fn (IncomeVoucherComparisonStatus $status): string => $status->label(), $source->statuses()), IncomeVoucherSource::cases()),
        );
    }

    public function test_every_source_has_its_voucher_type_route_and_columns(): void
    {
        $this->assertSame(['25', '27', '14', '2', '43', '26', '28'], array_map(fn (IncomeVoucherSource $source): string => $source->voucherType(), IncomeVoucherSource::cases()));
        $this->assertSame(
            ['comparar-ingresos-internos', 'comparar-recaudo-por-clasificar', 'comparar-recaudo-transferencias', 'comparar-otros-recaudos', 'comparar-retenciones-ica', 'comparar-liquidacion-ingresos-internos', 'comparar-liquidacion-recaudo-transferencia'],
            array_map(fn (IncomeVoucherSource $source): string => $source->routeSegment(), IncomeVoucherSource::cases()),
        );
        $this->assertSame([false, false, true, false, false, false, false], array_map(fn (IncomeVoucherSource $source): bool => $source->hasPaymentMethod(), IncomeVoucherSource::cases()));
        $this->assertSame([2, 0, 0, 2, 2, 2, 2], array_map(fn (IncomeVoucherSource $source): int => $source->shownDecimals(), IncomeVoucherSource::cases()));
        $this->assertSame(IncomeVoucherSource::OtherCollection, IncomeVoucherSource::tryFrom('otros-recaudos'));
        $this->assertSame(IncomeVoucherSource::InternalIncomeLiquidation, IncomeVoucherSource::tryFrom('liquidacion-ingresos-internos'));
        $this->assertSame(IncomeVoucherSource::TransferCollectionLiquidation, IncomeVoucherSource::tryFrom('liquidacion-recaudo-transferencia'));
        $this->assertSame(
            ['Comparar liquidación ingresos internos - contabilidad', 'Comparar liquidación recaudo transferencia - contabilidad'],
            [IncomeVoucherSource::InternalIncomeLiquidation->title(), IncomeVoucherSource::TransferCollectionLiquidation->title()],
        );
        $this->assertNull(IncomeVoucherSource::tryFrom('x'));
    }
}
