<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\SuperavitSearch;
use PHPUnit\Framework\TestCase;

final class SuperavitSearchTest extends TestCase
{
    public function test_it_reads_the_filters(): void
    {
        $search = SuperavitSearch::fromInput(['numero' => ' 7 ', 'acto' => '44', 'fuente' => '1.2.1', 'texto' => 'x', 'valor' => '1,000.50', 'estado' => 'N', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31', 'pagina' => '3', 'por_pagina' => '20']);

        $this->assertSame([7, 44, '1.2.1', 'x', 'N', '2026-01-01', '2026-01-31', 3, 20], [$search->number, $search->agreement, $search->source, $search->text, $search->status, $search->dateFrom, $search->dateTo, $search->page, $search->perPage]);
        $this->assertSame(1000.5, (float) $search->value);
        $this->assertSame('', SuperavitSearch::fromInput(['estado' => 'X'])->status);
        $this->assertNull(SuperavitSearch::fromInput(['pagina' => '3'], allPages: true)->perPage);
    }

    public function test_dates_do_not_apply_to_a_number_a_text_or_an_agreement(): void
    {
        $this->assertTrue((new SuperavitSearch(value: '5', source: '1.2.1'))->isDateRangeApplied());
        foreach ([new SuperavitSearch(number: 1), new SuperavitSearch(text: 'x'), new SuperavitSearch(agreement: 4)] as $search) {
            $this->assertFalse($search->isDateRangeApplied());
        }
    }

    public function test_the_filters_in_words_leave_out_what_was_not_applied(): void
    {
        $byNumber = (new SuperavitSearch(status: 'N', dateFrom: '2026-01-01', number: 7))->label();
        $this->assertStringContainsString('7', $byNumber);
        $this->assertStringNotContainsString('Anulado', $byNumber);
        $this->assertStringNotContainsString('2026', (new SuperavitSearch(dateFrom: '2026-01-01', agreement: 4))->label());
    }
}
