<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\RegistroContratoSearch;
use PHPUnit\Framework\TestCase;

final class RegistroContratoSearchTest extends TestCase
{
    public function test_it_reads_the_screen_fields_and_drops_what_does_not_serve(): void
    {
        $search = RegistroContratoSearch::fromInput([
            'numero' => '12', 'cdp' => '7', 'rp' => 'x', 'texto' => ' vías ', 'valor' => '1,500.50', 'estado' => 'A', 'adicion' => 'S',
            'fecha_inicial' => '2026-01-01', 'fecha_final' => 'mañana', 'pagina' => '0', 'por_pagina' => '',
        ]);

        $this->assertEquals(new RegistroContratoSearch('vías', 'A', '2026-01-01', '', 1, null, 12, '1500.50', 7, null, 'S'), $search);
        $this->assertSame(['', ''], [RegistroContratoSearch::fromInput(['estado' => 'X'])->status, RegistroContratoSearch::fromInput(['adicion' => '1'])->additions]);
    }

    public function test_the_label_names_the_filters_applied(): void
    {
        $this->assertSame('Registro: 12', (new RegistroContratoSearch(text: 'vías', number: 12))->label());
        $this->assertSame('Buscar: vías   ·   RP: 9   ·   Estado: Con RP', (new RegistroContratoSearch(text: 'vías', status: 'A', dateFrom: '2026-01-01', rp: 9))->label());
        $this->assertSame('Valor: 1,500.50   ·   Adiciones: Solo adiciones   ·   Desde 01/01/2026', (new RegistroContratoSearch(dateFrom: '2026-01-01', value: '1500.5', additions: 'S'))->label());
    }
}
