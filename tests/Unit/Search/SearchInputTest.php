<?php

declare(strict_types=1);

namespace Tests\Unit\Search;

use App\Search\SearchInput;
use PHPUnit\Framework\TestCase;

final class SearchInputTest extends TestCase
{
    public function test_it_reads_each_kind_of_filter(): void
    {
        $input = new SearchInput(['texto' => ' meta ', 'fecha' => '2026-03-01', 'numero' => '0014', 'valor' => '1,000.50', 'estado' => 'N', 'pagina' => '3', 'por_pagina' => '100']);

        $this->assertSame(['meta', '2026-03-01', 14, '1000.50', 'N', 3, 100], [
            $input->text('texto'), $input->date('fecha'), $input->number('numero'), $input->amount('valor'), $input->choice('estado', ['N' => 'Anulado']), $input->page(), $input->perPage(),
        ]);
    }

    public function test_a_multiple_choice_is_a_list_without_blanks_or_repeats(): void
    {
        $input = new SearchInput(['fuente' => ['1.1', ' 1.2 ', '', '1.1', ['x']], 'programa' => '2409']);

        $this->assertSame([['1.1', '1.2'], ['2409'], []], [$input->texts('fuente'), $input->texts('programa'), $input->texts('no_viene')]);
    }

    public function test_what_is_not_valid_does_not_filter(): void
    {
        $input = new SearchInput(['texto' => ['a'], 'fecha' => "2026-03-01' OR 1", 'numero' => '14a', 'valor' => '-5', 'estado' => 'X', 'pagina' => '-2', 'por_pagina' => '5000']);

        $this->assertSame(['', '', null, null, '', 1, 25], [
            $input->text('texto'), $input->date('fecha'), $input->number('numero'), $input->amount('valor'), $input->choice('estado', ['N' => 'Anulado']), $input->page(), $input->perPage(),
        ]);
        $this->assertNull($input->number('no_viene'));
        $this->assertNull((new SearchInput([]))->perPage());
    }
}
