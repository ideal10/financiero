<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReport;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReportFilters;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The report reads what teso-reporteidentificados.php read, quirks included.
 */
final class IdentificacionReportTest extends TestCase
{
    use CollectionTables;

    private ?IdentificacionReport $report = null;

    public function test_without_filters_it_lists_every_creation_collection_newest_number_first(): void
    {
        // Ordered as numbers (11 before 9), and the reversal row of 5 (movement 401) is not listed.
        $this->assertSame(['11', '9', '8', '7', '6', '5', '4'], $this->numbers(new IdentificacionReportFilters()));
    }

    public function test_it_maps_each_collection_with_its_values(): void
    {
        $rows = $this->report()->rows(new IdentificacionReportFilters('2026-03-20', '2026-03-20'));

        $this->assertCount(1, $rows);
        $this->assertSame([
            'number' => '6',
            'concept' => 'APORTES MARZO',
            'third_party' => '900 - ANA PEREZ',
            'bank_account' => '123-45',
            'date' => '2026-03-20',
            'value' => 1500.5,
            'status' => 'S',
            'status_text' => 'POR IDENTIFICAR',
            'is_pending' => true,
            'identification' => null,
        ], $rows[0]->toArray());
    }

    public function test_two_dates_give_a_range_including_both_ends(): void
    {
        $this->assertSame(['7', '6', '5'], $this->numbers(new IdentificacionReportFilters('2026-03-10', '2026-03-31')));
        $this->assertSame([], $this->numbers(new IdentificacionReportFilters('2026-03-31', '2026-03-10')));
    }

    public function test_a_start_date_alone_lists_from_that_day_on(): void
    {
        $this->assertSame(['11', '9', '8', '7'], $this->numbers(new IdentificacionReportFilters('2026-03-31')));
    }

    public function test_an_end_date_alone_lists_up_to_that_day(): void
    {
        $this->assertSame(['6', '5', '4'], $this->numbers(new IdentificacionReportFilters(dateTo: '2026-03-20')));
    }

    public function test_the_status_filter_keeps_the_collections_in_that_status(): void
    {
        $this->assertSame(['11', '6', '4'], $this->numbers(new IdentificacionReportFilters(status: 'S')));
        $this->assertSame(['9', '7', '5'], $this->numbers(new IdentificacionReportFilters(status: 'I')));
    }

    public function test_the_status_and_the_dates_filter_together(): void
    {
        $this->assertSame(['7', '5'], $this->numbers(new IdentificacionReportFilters('2026-03-01', '2026-03-31', 'I')));
        $this->assertSame(['11'], $this->numbers(new IdentificacionReportFilters('2026-04-30', status: 'S')));
    }

    public function test_a_status_is_compared_as_given_and_never_run_as_sql(): void
    {
        // The screen only offers I and S, but any value was accepted: N lists the annulled ones.
        $this->assertSame(['8'], $this->numbers(new IdentificacionReportFilters(status: 'N')));
        $this->assertSame([], $this->numbers(new IdentificacionReportFilters(status: "x' OR '1'='1")));
    }

    public function test_a_pending_collection_says_so(): void
    {
        $rows = $this->byNumber(new IdentificacionReportFilters());

        $this->assertSame('POR IDENTIFICAR', $rows['6']->statusText());
        $this->assertTrue($rows['6']->isPending());
        $this->assertNull($rows['6']->identification);
    }

    public function test_a_collection_with_an_identification_gives_its_number(): void
    {
        $rows = $this->byNumber(new IdentificacionReportFilters());

        $this->assertSame('IDENTIFICADO: 11', $rows['5']->statusText());
        $this->assertFalse($rows['5']->isPending());
        $this->assertSame('11', $rows['5']->identification);
    }

    public function test_any_status_but_pending_is_shown_as_identified_even_without_an_identification(): void
    {
        $rows = $this->byNumber(new IdentificacionReportFilters());

        // 9 is identified but has no identification, and 8 is annulled: both read "IDENTIFICADO: " with a blank id.
        $this->assertSame('IDENTIFICADO: ', $rows['9']->statusText());
        $this->assertSame('IDENTIFICADO: ', $rows['8']->statusText());
        $this->assertNull($rows['9']->identification);
    }

    public function test_the_identification_is_the_first_one_found_even_when_it_was_annulled(): void
    {
        $rows = $this->byNumber(new IdentificacionReportFilters());

        // 7 has the annulled identification 21 and the active 22.
        $this->assertSame('IDENTIFICADO: 21', $rows['7']->statusText());
    }

    public function test_the_identification_of_a_pending_collection_is_not_looked_up(): void
    {
        // 4 is pending but has an (annulled) identification 30: the report says only that it is pending.
        $rows = $this->byNumber(new IdentificacionReportFilters());

        $this->assertSame('POR IDENTIFICAR', $rows['4']->statusText());
        $this->assertNull($rows['4']->identification);
    }

    public function test_the_third_party_is_its_document_and_name_with_the_dash_even_without_a_name(): void
    {
        $rows = $this->byNumber(new IdentificacionReportFilters());

        $this->assertSame('800 - BANCO AGRARIO', $rows['5']->thirdPartyLabel());
        $this->assertSame('999 - ', $rows['11']->thirdPartyLabel());
    }

    public function test_the_total_is_the_sum_of_the_values_listed(): void
    {
        $report = $this->report();

        $this->assertEqualsWithDelta(1775.75, IdentificacionReport::total($report->rows(new IdentificacionReportFilters())), 0.0001);
        $this->assertSame(0.0, IdentificacionReport::total([]));
    }

    /**
     * @return list<string>
     */
    private function numbers(IdentificacionReportFilters $filters): array
    {
        return array_map(fn ($row): string => $row->number, $this->report()->rows($filters));
    }

    /**
     * @return array<string, \Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReportRow>
     */
    private function byNumber(IdentificacionReportFilters $filters): array
    {
        $rows = [];
        foreach ($this->report()->rows($filters) as $row) {
            $rows[$row->number] = $row;
        }

        return $rows;
    }

    private function report(): IdentificacionReport
    {
        if ($this->report === null) {
            $con = $this->database();
            $this->report = new IdentificacionReport($this->throwawayConnection(), new LegacyNames($con));
        }

        return $this->report;
    }

    private function database(): mysqli
    {
        $con = $this->collectionDatabase();
        $this->savedCollection($con, 4, '2026-02-10', 'S', 'FEBRERO', '900', ['20']);
        $this->savedCollection($con, 5, '2026-03-10', 'I', 'ENERO PASADO', '800', ['10']);
        $this->savedCollection($con, 5, '2026-03-12', 'S', 'REVERSION', '800', ['10'], '401');
        $this->savedCollection($con, 6, '2026-03-20', 'S', 'APORTES MARZO', '900', ['1000', '500.5']);
        $this->savedCollection($con, 7, '2026-03-31', 'I', 'APORTES MARZO', '900', ['70']);
        $this->savedCollection($con, 8, '2026-04-02', 'N', 'ABRIL', '900', ['80']);
        $this->savedCollection($con, 9, '2026-04-03', 'I', 'ABRIL 2', '900', ['90']);
        $this->savedCollection($con, 11, '2026-05-01', 'S', 'MAYO', '999', ['5.25']);
        $this->savedIdentification($con, 11, 5, '2026-03-11', 'S');
        $this->savedIdentification($con, 21, 7, '2026-04-01', 'N');
        $this->savedIdentification($con, 22, 7, '2026-04-02', 'S');
        $this->savedIdentification($con, 30, 4, '2026-02-11', 'N');

        return $con;
    }
}
