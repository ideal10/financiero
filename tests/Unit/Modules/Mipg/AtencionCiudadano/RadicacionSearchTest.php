<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AtencionCiudadano;

use Modules\Mipg\AtencionCiudadano\RadicacionSearch;
use PHPUnit\Framework\TestCase;

final class RadicacionSearchTest extends TestCase
{
    public function test_a_single_or_wrong_date_does_not_filter(): void
    {
        $this->assertFalse(RadicacionSearch::fromInput(['fecha_inicial' => '2026-03-01'])->filtersByDate());
        $this->assertFalse(RadicacionSearch::fromInput(['fecha_inicial' => '2026-02-30', 'fecha_final' => '2026-03-01'])->filtersByDate());
    }

    public function test_unknown_values_do_not_filter(): void
    {
        $search = RadicacionSearch::fromInput(['proceso' => 'XX', 'tipo' => "1' OR 1", 'dependencia' => 'a', 'pagina' => '-1', 'por_pagina' => '0']);

        $this->assertSame(['', '', '', 1, null], [$search->process, $search->type, $search->dependency, $search->page, $search->perPage]);
    }

    public function test_the_filters_as_they_are_printed(): void
    {
        $search = RadicacionSearch::fromInput(['proceso' => 'AV', 'tipo' => '3', 'fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31', 'tercero' => 'lopez']);

        $this->assertSame(['Fechas' => 'Del 01/03/2026 al 31/03/2026', 'Clase de proceso' => 'Vencidos', 'Tipo de radicación' => 'Queja', 'Tercero' => 'lopez'], $search->labels('Queja'));
    }
}
