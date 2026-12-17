<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\CambioBanco\CambioBancoSearch;
use PHPUnit\Framework\TestCase;

final class CambioBancoSearchTest extends TestCase
{
    public function test_an_empty_form_searches_everything_ten_at_a_time(): void
    {
        $search = CambioBancoSearch::fromInput([]);

        $this->assertSame(['', '', 1, 10], [$search->term, $search->thirdParty, $search->page, $search->perPage]);
    }

    public function test_it_trims_the_filters_and_keeps_the_page(): void
    {
        $search = CambioBancoSearch::fromInput(['buscar' => '  1520 ', 'tercero' => ' Pérez ', 'pagina' => '3', 'por_pagina' => '50']);

        $this->assertSame(['1520', 'Pérez', 3, 50], [$search->term, $search->thirdParty, $search->page, $search->perPage]);
    }

    public function test_a_page_size_the_screen_does_not_offer_shows_every_row(): void
    {
        $this->assertNull(CambioBancoSearch::fromInput(['por_pagina' => ''])->perPage);
        $this->assertNull(CambioBancoSearch::fromInput(['por_pagina' => '-1'])->perPage);
        $this->assertNull(CambioBancoSearch::fromInput(['por_pagina' => '1000000'])->perPage);
    }

    public function test_a_page_below_one_is_the_first_page(): void
    {
        $this->assertSame(1, CambioBancoSearch::fromInput(['pagina' => '-4'])->page);
    }

    public function test_the_like_pattern_takes_the_wildcards_of_the_term_literally(): void
    {
        $this->assertSame('%50\\%\\_a\\\\b%', CambioBancoSearch::contains('50%_a\\b'));
    }
}
