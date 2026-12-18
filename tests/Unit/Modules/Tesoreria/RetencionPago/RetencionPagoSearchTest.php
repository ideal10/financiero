<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use Modules\Tesoreria\RetencionPago\RetencionPagoSearch;
use PHPUnit\Framework\TestCase;

final class RetencionPagoSearchTest extends TestCase
{
    public function test_the_text_matches_part_of_the_code_or_the_name_ignoring_case(): void
    {
        $search = RetencionPagoSearch::fromInput(['texto' => ' fuEnte ', 'estado' => 'X']);

        $this->assertSame('', $search->status);
        $this->assertTrue($search->matches(['code' => '3', 'name' => 'RETEFUENTE', 'status' => 'N']));
        $this->assertTrue((new RetencionPagoSearch('12'))->matches(['code' => '12', 'name' => 'ICA', 'status' => 'S']));
        $this->assertFalse($search->matches(['code' => '3', 'name' => 'ICA', 'status' => 'S']));
    }

    public function test_the_state_filters_active_and_inactive(): void
    {
        $this->assertFalse((new RetencionPagoSearch(status: 'S'))->matches(['code' => '1', 'name' => 'A', 'status' => 'N']));
        $this->assertTrue((new RetencionPagoSearch(status: 'N'))->matches(['code' => '1', 'name' => 'A', 'status' => 'A']));
        $this->assertSame('Texto: ica   ·   Estado: Activos', (new RetencionPagoSearch('ica', 'S'))->label());
        $this->assertSame('Sin filtros', (new RetencionPagoSearch())->label());
    }
}
