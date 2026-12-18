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
        $base = ['fecha' => '2026-03-10', 'orden' => '50', 'concepto' => ' PAGO '];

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

    public function test_the_search_takes_both_dates_or_none_and_known_states(): void
    {
        $search = EgresoSearch::fromInput(['fecha_inicial' => '2026-01-01', 'estado' => 'X', 'orden' => '1.234', 'por_pagina' => '0']);

        $this->assertSame(['', '', '', '1234', null], [$search->from, $search->to, $search->status, $search->order, $search->perPage]);
        $this->assertSame(25, EgresoSearch::fromInput([])->perPage);
    }
}
