<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use Modules\Tesoreria\NotaBancaria\InvalidNotaBancaria;
use Modules\Tesoreria\NotaBancaria\NotaBancariaSearch;
use Modules\Tesoreria\NotaBancaria\NuevaNotaBancaria;
use PHPUnit\Framework\TestCase;

final class NuevaNotaBancariaTest extends TestCase
{
    private const array LINE = ['centro_costo' => '01', 'documento' => ' EXT,1 ', 'cuenta_bancaria' => '123-45', 'gasto' => '01', 'valor' => '1000.004'];

    public function test_it_reads_the_date_concept_and_lines(): void
    {
        $note = NuevaNotaBancaria::fromInput(['fecha' => '2026-03-10', 'concepto' => ' GMF ', 'tipo_mov' => '101', 'lineas' => json_encode([self::LINE, [...self::LINE, 'valor' => '5']])]);

        $this->assertSame(['2026-03-10', 'GMF', '101', '2026'], [$note->date, $note->concept, $note->movementType, $note->year()]);
        // A comma in a field stays in it: the legacy screen joined the fields with commas.
        $this->assertSame(['cost_center' => '01', 'document' => 'EXT,1', 'bank_account' => '123-45', 'charge' => '01', 'value' => 1000.0], $note->lines[0]);
        $this->assertSame(1005.0, $note->total());
    }

    public function test_what_it_refuses(): void
    {
        $base = ['fecha' => '2026-03-10', 'concepto' => 'GMF', 'lineas' => json_encode([self::LINE])];

        foreach ([
            [[...$base, 'fecha' => '2026-02-30'], NuevaNotaBancaria::MISSING_DATA],
            [[...$base, 'concepto' => ' '], NuevaNotaBancaria::MISSING_DATA],
            [[...$base, 'concepto' => str_repeat('á', 201)], NuevaNotaBancaria::CONCEPT_TOO_LONG],
            [[...$base, 'lineas' => '[]'], NuevaNotaBancaria::NO_LINES],
            [[...$base, 'lineas' => 'x'], NuevaNotaBancaria::NO_LINES],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'documento' => '']])], NuevaNotaBancaria::MISSING_DATA],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'gasto' => '']])], NuevaNotaBancaria::MISSING_DATA],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'documento' => str_repeat('x', 81)]])], NuevaNotaBancaria::DOCUMENT_TOO_LONG],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'valor' => '0']])], NuevaNotaBancaria::INVALID_VALUE],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'valor' => '-5']])], NuevaNotaBancaria::INVALID_VALUE],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'valor' => 'diez']])], NuevaNotaBancaria::INVALID_VALUE],
        ] as [$input, $message]) {
            try {
                NuevaNotaBancaria::fromInput($input);
                $this->fail('Accepted '.json_encode($input));
            } catch (InvalidNotaBancaria $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }

    public function test_the_search_takes_both_dates_or_none_and_known_states(): void
    {
        $search = NotaBancariaSearch::fromInput(['numero' => ' 1.234 ', 'fecha_inicial' => '2026-01-01', 'estado' => 'X', 'por_pagina' => '0']);

        $this->assertSame(['1234', '', '', '', null], [$search->number, $search->from, $search->to, $search->status, $search->perPage]);
        $this->assertSame(25, NotaBancariaSearch::fromInput([])->perPage);
        $this->assertSame(['2026-01-01', '2026-03-31', 'R'], (fn (NotaBancariaSearch $s): array => [$s->from, $s->to, $s->status])(NotaBancariaSearch::fromInput(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-03-31', 'estado' => 'R'])));
        $this->assertNull(NotaBancariaSearch::fromInput(['por_pagina' => '10', 'pagina' => '3'])->all()->perPage);
    }
}
