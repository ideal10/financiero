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
        $note = NuevaNotaBancaria::fromInput(['fecha' => '2026-03-10', 'concepto' => " GMF \n MARZO ", 'lineas' => json_encode([self::LINE, [...self::LINE, 'valor' => '5']])]);

        $this->assertSame(['2026-03-10', 'GMF MARZO', '2026'], [$note->date, $note->concept, $note->year()]);
        $this->assertSame(['cost_center' => '01', 'document' => 'EXT,1', 'bank_account' => '123-45', 'charge' => '01', 'account' => '', 'value' => 1000.0], $note->lines[0]);
        $this->assertSame(1005.0, $note->total());
    }

    public function test_what_it_refuses(): void
    {
        $base = ['fecha' => '2026-03-10', 'concepto' => 'GMF', 'lineas' => json_encode([self::LINE])];

        foreach ([
            [[...$base, 'fecha' => '2026-02-30'], NuevaNotaBancaria::INVALID_DATE],
            [[...$base, 'concepto' => ' '], NuevaNotaBancaria::NO_CONCEPT],
            [[...$base, 'concepto' => str_repeat('á', 201)], 'El concepto no puede pasar de 200 caracteres.'],
            [[...$base, 'lineas' => '[]'], NuevaNotaBancaria::NO_LINES],
            [[...$base, 'lineas' => 'x'], NuevaNotaBancaria::NO_LINES],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'documento' => '']])], NuevaNotaBancaria::MISSING_DATA],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'gasto' => '']])], NuevaNotaBancaria::MISSING_DATA],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'documento' => str_repeat('x', 81)]])], 'El documento del banco no puede pasar de 80 caracteres.'],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'valor' => '0']])], NuevaNotaBancaria::INVALID_VALUE],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'valor' => '-5']])], NuevaNotaBancaria::INVALID_VALUE],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'valor' => 'diez']])], NuevaNotaBancaria::INVALID_VALUE],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'valor' => '0.004']])], NuevaNotaBancaria::INVALID_VALUE],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'valor' => '1e999']])], NuevaNotaBancaria::INVALID_VALUE],
            [[...$base, 'lineas' => json_encode([[...self::LINE, 'gasto' => ['01']]])], NuevaNotaBancaria::MISSING_DATA],
        ] as [$input, $message]) {
            try {
                NuevaNotaBancaria::fromInput($input);
                $this->fail('Accepted '.json_encode($input));
            } catch (InvalidNotaBancaria $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }

    public function test_la_vista_previa_admite_que_falten_el_concepto_y_los_movimientos(): void
    {
        $draft = NuevaNotaBancaria::draft(['fecha' => '2026-03-10', 'lineas' => '[]']);

        $this->assertSame(['', [], 0.0], [$draft->concept, $draft->lines, $draft->total()]);
    }

    public function test_los_filtros_de_buscar_y_como_se_nombran_en_el_excel(): void
    {
        $search = NotaBancariaSearch::fromInput(['numero' => '1234', 'fecha_inicial' => '2026-01-01', 'estado' => 'X', 'por_pagina' => '']);
        $this->assertSame([1234, '2026-01-01', '', null], [$search->number, $search->dateFrom, $search->status, $search->perPage]);
        $this->assertFalse($search->isDateRangeApplied());
        $this->assertStringContainsString('1234', $search->label());
        $this->assertStringNotContainsString('01/01/2026', $search->label());

        $label = NotaBancariaSearch::fromInput(['cuenta' => '123-45', 'gasto' => '04', 'valor' => '1,000', 'estado' => 'R', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-03-31'])->label();
        foreach (['123-45', '04', '1,000.00', 'Reversada', '01/01/2026', '31/03/2026'] as $part) {
            $this->assertStringContainsString($part, $label);
        }
    }
}
