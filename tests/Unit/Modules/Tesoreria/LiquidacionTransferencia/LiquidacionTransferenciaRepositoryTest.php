<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaFilters;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaListed;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaSearch;
use PHPUnit\Framework\TestCase;

final class LiquidacionTransferenciaRepositoryTest extends TestCase
{
    use LiquidacionTransferenciaTables;

    public function test_the_search_lists_the_settlements_of_the_dates_newest_first_without_their_reversal_row(): void
    {
        $this->liquidationDatabase();

        $result = $this->repository()->search($this->search(dateFrom: '2026-03-01', dateTo: '2026-03-31'));

        // 15 has a 101 and a 301 row: only the 101 is listed.
        $this->assertSame([16, 15, 14, 13, 12, 11, 10], array_map(static fn (LiquidacionTransferenciaListed $row): int => $row->number, $result['rows']));
        $this->assertSame(7, $result['total']);
        $this->assertEquals(
            new LiquidacionTransferenciaListed(11, 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - RECAUDO SSF', '1007', 'ANA PEREZ GOMEZ', '02/03/2026', 'SSF', 500.0, 'S', null),
            $result['rows'][5],
        );
    }

    public function test_the_search_shows_the_active_collection_of_a_settlement(): void
    {
        $this->liquidationDatabase();

        $rows = array_column($this->repository()->search($this->search(dateFrom: '2026-03-01', dateTo: '2026-03-31'))['rows'], 'collection', 'number');

        // 12 and 13 have an active collection; 16's only collection is annulled.
        $this->assertSame([16 => null, 15 => null, 14 => null, 13 => 2, 12 => 1, 11 => null, 10 => null], $rows);
    }

    public function test_the_text_matches_the_start_of_the_concept_or_of_the_number(): void
    {
        $this->liquidationDatabase();

        $this->assertSame([10], $this->numbers($this->search(text: 'APORTES')));
        // Legacy quirk: LIKE 'text%', not '%text%'.
        $this->assertSame([], $this->numbers($this->search(text: 'MARZO')));
        $this->assertSame([16, 15, 14, 13, 12, 11, 10], $this->numbers($this->search(text: '1')));
        $this->assertSame([16], $this->numbers($this->search(text: '16')));
    }

    public function test_legacy_quirk_the_dates_are_not_applied_when_the_text_the_number_or_the_document_is_set(): void
    {
        $this->liquidationDatabase();

        // The range is 2020: nothing without a filter, everything the filter finds with one.
        $this->assertSame([], $this->numbers($this->search(dateFrom: '2020-01-01', dateTo: '2020-12-31')));
        $this->assertSame([10], $this->numbers($this->search(dateFrom: '2020-01-01', dateTo: '2020-12-31', text: 'APORTES')));
        $this->assertSame([14], $this->numbers($this->search(dateFrom: '2020-01-01', dateTo: '2020-12-31', number: '14')));
        $this->assertSame([13], $this->numbers($this->search(dateFrom: '2020-01-01', dateTo: '2020-12-31', document: '8925')));
    }

    public function test_legacy_quirk_a_missing_start_lists_up_to_the_end_and_a_missing_end_lists_nothing(): void
    {
        $this->liquidationDatabase();

        // fecha BETWEEN '0000-00-00' AND the end, and BETWEEN the start AND '0000-00-00'.
        $this->assertSame([16, 15, 14, 13, 12, 11, 10], $this->numbers($this->search(dateTo: '2026-12-31')));
        $this->assertSame([], $this->numbers($this->search(dateFrom: '2026-01-01')));
    }

    public function test_the_number_and_the_document_match_as_numbers(): void
    {
        $this->liquidationDatabase();
        $this->assertSame([10], $this->numbers($this->search(number: '10')));
        // Legacy quirk: the document is compared as a number, so "892-1" also finds 892.
        $this->assertSame([16, 15, 14, 12, 10], $this->numbers($this->search(document: '892-1')));
        $this->assertSame([11], $this->numbers($this->search(document: '1007')));
    }

    public function test_it_pages_and_counts_every_match(): void
    {
        $this->liquidationDatabase();

        $page = $this->repository()->search(new LiquidacionTransferenciaSearch(new LiquidacionTransferenciaFilters('2026-01-01', '2026-12-31'), 2, 3));

        $this->assertSame([13, 12, 11], array_column($page['rows'], 'number'));
        $this->assertSame(7, $page['total']);
        $this->assertCount(7, $this->repository()->search(LiquidacionTransferenciaSearch::all(new LiquidacionTransferenciaFilters('2026-01-01', '2026-12-31')))['rows']);
    }

    public function test_the_contributor_is_named_by_prefix_but_a_blank_one_is_not_named_in_the_list(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("UPDATE tesorecaudotransferencialiquidar SET tercero = '' WHERE id_recaudo = 14");
        $con->query("UPDATE tesorecaudotransferencialiquidar SET tercero = '89' WHERE id_recaudo = 13");

        $rows = array_column($this->repository()->search($this->search(dateFrom: '2026-03-01', dateTo: '2026-03-31'))['rows'], 'thirdPartyName', 'number');

        // '89' names the first third party that starts with it; the blank one is left unnamed in the list.
        $this->assertSame('DEPARTAMENTO DEL META', $rows[13]);
        $this->assertSame('', $rows[14]);
        // Ver names a blank document with the first third party (by document: 1007 sorts before 892).
        $this->assertSame('ANA PEREZ GOMEZ', $this->repository()->thirdPartyName(''));
        $this->assertSame('', $this->repository()->thirdPartyName('55'));
        $this->assertSame('ANA PEREZ GOMEZ', $this->repository()->thirdPartyName('1007'));
    }

    public function test_it_finds_a_settlement_with_its_lines_and_names(): void
    {
        $this->liquidationDatabase();

        $settlement = $this->repository()->find(10);

        $this->assertNotNull($settlement);
        $this->assertSame(['10', '2026-03-01', '2026', 'APORTES DE MARZO', '892', 'DEPARTAMENTO DEL META', '1000.5', 'S'], [
            (string) $settlement->number, $settlement->date, $settlement->fiscalYear, $settlement->concept, $settlement->thirdParty, $settlement->thirdPartyName, $settlement->total, $settlement->status,
        ]);
        $this->assertNull($settlement->collection);
        $this->assertSame(
            [['13', 'Alumbrado publico', '16', 'ADMINISTRACION CENTRAL', '1.2.3', 'SOBRETASA', '600.25'], ['14', 'Aseo', '16', 'ADMINISTRACION CENTRAL', '1.2.3', 'SOBRETASA', '400.25']],
            array_map(static fn ($line): array => [$line->income, $line->incomeName, $line->section, $line->sectionName, $line->source, $line->sourceName, $line->value], $settlement->lines),
        );
        $this->assertNull($this->repository()->find(99));
    }

    /** The same section exists once per fiscal year; a line must still show once. */
    public function test_a_section_of_two_fiscal_years_does_not_repeat_the_lines(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("INSERT INTO pptoseccion_presupuestal VALUES ('16', '01', 'CENTRAL 2027', 'S', '', 9, 2027)");

        $lines = $this->repository()->find(10)->lines ?? [];

        $this->assertSame(['13', '14'], array_map(static fn ($line): string => $line->income, $lines));
        $this->assertSame('CENTRAL 2027', $lines[0]->sectionName);
    }

    public function test_a_reversed_settlement_is_found_by_its_101_row(): void
    {
        $this->liquidationDatabase();

        $settlement = $this->repository()->find(15);

        $this->assertSame(['R', 'REVERSADA', '2026-03-06'], [$settlement->status, $settlement->concept, $settlement->date]);
    }

    public function test_legacy_quirk_a_line_whose_income_no_longer_exists_is_not_shown(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("DELETE FROM tesoingresos WHERE codigo = '14'");

        // Ver reads the lines with an INNER JOIN on the incomes: the total (1000.5) still counts line 14.
        $settlement = $this->repository()->find(10);

        $this->assertSame(['13'], array_column($settlement->lines, 'income'));
        $this->assertSame('1000.5', $settlement->total);
    }

    public function test_legacy_quirk_a_line_whose_section_or_source_has_no_name_is_shown_with_a_blank_one(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("UPDATE tesorecaudotransferencialiquidar_det SET cc = '99', fuente = '' WHERE id_recaudo = 11");

        $line = $this->repository()->find(11)->lines[0];

        $this->assertSame(['99', '', '', ''], [$line->section, $line->sectionName, $line->source, $line->sourceName]);
    }

    public function test_it_knows_the_active_collection_that_collects_a_settlement(): void
    {
        $this->liquidationDatabase();

        $this->assertSame(1, $this->repository()->find(12)->collection);
        // Still S, but collected: it cannot be changed.
        $this->assertSame([2, false], [$this->repository()->find(13)->collection, $this->repository()->find(13)->canChange()]);
        // The annulled collection does not tie settlement 16.
        $this->assertSame([null, true], [$this->repository()->find(16)->collection, $this->repository()->find(16)->canChange()]);
    }

    public function test_it_gives_the_neighbors_and_the_latest_number(): void
    {
        $this->liquidationDatabase();

        $this->assertSame(['previous' => 10, 'next' => 12], $this->repository()->neighbors(11));
        $this->assertSame(['previous' => null, 'next' => 11], $this->repository()->neighbors(10));
        $this->assertSame(['previous' => 15, 'next' => null], $this->repository()->neighbors(16));
        $this->assertSame(16, $this->repository()->latest());
    }

    public function test_without_settlements_there_is_no_latest(): void
    {
        $con = $this->liquidationDatabase();
        $con->query('DELETE FROM tesorecaudotransferencialiquidar');

        $this->assertNull($this->repository()->latest());
    }

    /**
     * @return list<int>
     */
    private function numbers(LiquidacionTransferenciaSearch $search): array
    {
        return array_map(static fn (LiquidacionTransferenciaListed $row): int => $row->number, $this->repository()->search($search)['rows']);
    }

    private function search(string $dateFrom = '', string $dateTo = '', string $number = '', string $document = '', string $text = ''): LiquidacionTransferenciaSearch
    {
        return LiquidacionTransferenciaSearch::all(new LiquidacionTransferenciaFilters($dateFrom, $dateTo, $number, $document, $text));
    }
}
