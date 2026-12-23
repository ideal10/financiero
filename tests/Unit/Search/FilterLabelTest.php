<?php

declare(strict_types=1);

namespace Tests\Unit\Search;

use App\Search\FilterLabel;
use PHPUnit\Framework\TestCase;

final class FilterLabelTest extends TestCase
{
    public function test_it_names_only_the_filters_applied(): void
    {
        $this->assertSame('Sin filtros', FilterLabel::of(['Buscar' => '', 'Número' => null]));
        $this->assertSame('Buscar: META   ·   Número: 14   ·   Del 01/03/2026 al 31/03/2026', FilterLabel::of(['Buscar' => 'META', 'Estado' => '', 'Número' => 14], '2026-03-01', '2026-03-31'));
        $this->assertSame('Desde 01/03/2026', FilterLabel::of([], '2026-03-01'));
        $this->assertSame('Hasta 31/03/2026', FilterLabel::of([], '', '2026-03-31'));
        $this->assertSame(['1,000.50', null], [FilterLabel::amount('1000.5'), FilterLabel::amount(null)]);
    }
}
