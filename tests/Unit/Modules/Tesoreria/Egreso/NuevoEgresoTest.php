<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Egreso\EgresoSearch;
use Modules\Tesoreria\Egreso\InvalidEgreso;
use Modules\Tesoreria\Egreso\NuevoEgreso;
use PHPUnit\Framework\TestCase;

final class NuevoEgresoTest extends TestCase
{
    public function test_each_payment_type_needs_its_fields(): void
    {
        $base = ['fecha' => '2026-03-10', 'orden' => '50', 'concepto' => ' PAGO ', 'saldo' => '10'];

        $this->assertSame('PAGO', NuevoEgreso::fromInput([...$base, 'tipo_pago' => 'caja'])->concept);
        $this->assertSame('9', NuevoEgreso::fromInput([...$base, 'tipo_pago' => 'cheque', 'cuenta_bancaria' => '1', 'documento' => '9'])->document);
        $this->assertSame('1', NuevoEgreso::fromInput([...$base, 'tipo_pago' => 'medio', 'medio' => '1'])->mediumId);

        foreach ([
            [...$base, 'tipo_pago' => 'cheque', 'cuenta_bancaria' => '1'],
            [...$base, 'tipo_pago' => 'transferencia', 'documento' => '1'],
            [...$base, 'tipo_pago' => 'medio'],
            [...$base, 'tipo_pago' => ''],
            [...$base, 'tipo_pago' => 'caja', 'fecha' => '2026-02-30'],
            [...$base, 'tipo_pago' => 'caja', 'orden' => '5a'],
            [...$base, 'tipo_pago' => 'caja', 'concepto' => ' '],
        ] as $input) {
            try {
                NuevoEgreso::fromInput($input);
                $this->fail('Accepted '.json_encode($input));
            } catch (InvalidEgreso $e) {
                $this->assertSame(NuevoEgreso::MISSING_DATA, $e->getMessage());
            }
        }

        $this->expectExceptionMessage(NuevoEgreso::CONCEPT_TOO_LONG);
        NuevoEgreso::fromInput([...$base, 'tipo_pago' => 'caja', 'concepto' => str_repeat('á', 301)]);
    }

    public function test_the_values_by_line_are_read_or_refused(): void
    {
        $base = ['fecha' => '2026-03-10', 'orden' => '50', 'concepto' => 'PAGO', 'tipo_pago' => 'caja', 'saldo' => '10'];

        $this->assertNull(NuevoEgreso::fromInput($base)->lines);
        $this->assertSame([7 => 1.5, 8 => 0.0], NuevoEgreso::fromInput([...$base, 'rubros' => '[{"linea":7,"valor":1.5},{"linea":8,"valor":0}]'])->lines);

        // Un valor que no se entiende nunca se toma como "pagar todo el saldo".
        foreach (['x', '3', '[{"linea":7}]', '[{"linea":7,"valor":"abc"}]', '[{"linea":7,"valor":1},{"linea":7,"valor":2}]', '[{"linea":7,"valor":"1e999"}]'] as $lines) {
            try {
                NuevoEgreso::fromInput([...$base, 'rubros' => $lines]);
                $this->fail('Se aceptó '.$lines);
            } catch (InvalidEgreso $e) {
                $this->assertSame(NuevoEgreso::BAD_LINES, $e->getMessage());
            }
        }

        $this->expectExceptionMessage(NuevoEgreso::MISSING_DATA);
        NuevoEgreso::fromInput(['saldo' => ''] + $base);
    }

    public function test_the_search_ignores_the_dates_for_a_text_or_a_related_document(): void
    {
        $search = EgresoSearch::fromInput(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31', 'estado' => 'X', 'orden' => '1234', 'forma' => 'cheque', 'por_pagina' => '']);

        $this->assertSame(['', 1234, 'cheque', null], [$search->status, $search->order, $search->payment, $search->perPage]);
        $this->assertFalse($search->isDateRangeApplied());
        $this->assertTrue(EgresoSearch::fromInput(['valor' => '1,000'])->isDateRangeApplied());
        $this->assertStringContainsString('1234', $search->label());
    }
}
