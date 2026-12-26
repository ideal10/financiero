<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSearch;
use PHPUnit\Framework\TestCase;

final class RecaudoSgrSearchTest extends TestCase
{
    public function test_it_reads_the_filters_and_drops_the_unknown_options(): void
    {
        $search = RecaudoSgrSearch::fromInput(['numero' => ' 12 ', 'texto' => ' marzo ', 'valor' => '1,000.50', 'destino' => 'M', 'cuenta' => '45050', 'estado' => 'N', 'pagina' => '3', 'por_pagina' => '50']);
        $this->assertSame([12, 'marzo', '1000.50', 'M', '45050', 'N', 3, 50], [$search->number, $search->text, $search->value, $search->destination, $search->account, $search->status, $search->page, $search->perPage]);

        $search = RecaudoSgrSearch::fromInput(['numero' => 'x', 'destino' => 'X', 'estado' => 'R', 'pagina' => '-3', 'por_pagina' => '']);
        $this->assertSame([null, '', '', 1, null], [$search->number, $search->destination, $search->status, $search->page, $search->perPage]);
    }

    public function test_the_dates_do_not_apply_to_the_number_or_the_text(): void
    {
        $this->assertTrue((new RecaudoSgrSearch(value: '5'))->isDateRangeApplied());
        $this->assertFalse((new RecaudoSgrSearch(number: 1))->isDateRangeApplied());
        $this->assertFalse((new RecaudoSgrSearch(text: 'a'))->isDateRangeApplied());
    }

    public function test_the_label_says_only_the_filters_that_count(): void
    {
        $number = (new RecaudoSgrSearch(text: 'marzo', number: 7))->label();
        $this->assertStringContainsString('7', $number);
        $this->assertStringNotContainsString('marzo', $number);

        $label = (new RecaudoSgrSearch(dateFrom: '2026-01-01', status: 'N', destination: 'M'))->label();
        foreach (['Municipal', 'Anulado', '01/01/2026'] as $part) {
            $this->assertStringContainsString($part, $label);
        }
    }
}
