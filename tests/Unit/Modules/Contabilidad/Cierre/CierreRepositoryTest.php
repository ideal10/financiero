<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Cierre;

use Modules\Contabilidad\Cierre\CierreRepository;
use Modules\Contabilidad\Cierre\CierreSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The searches of the closings find what the legacy ones did, a type and its
 * dates, and the standard filters.
 */
final class CierreRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_a_row_has_the_value_of_its_lines_and_a_voucher_without_lines_has_none(): void
    {
        $rows = $this->repository()->search(new CierreSearch())['rows'];

        $this->assertSame(['id' => 4, 'date' => '2025-12-31', 'concept' => 'TRASLADO SALDOS PREDIAL', 'value' => 0.0, 'status' => '1'], $rows[0]);
        $this->assertSame(['id' => 3, 'date' => '2025-12-31', 'concept' => 'CIERRE 2025', 'value' => 150.75, 'status' => '1'], $rows[1]);
    }

    /**
     * @param  array<string, string>  $input
     * @param  list<int>  $numbers
     */
    #[DataProvider('searches')]
    public function test_it_finds_what_the_filters_say(array $input, array $numbers): void
    {
        $this->assertSame($numbers, array_column($this->repository()->search(CierreSearch::fromInput($input))['rows'], 'id'));
    }

    /**
     * @return array<string, array{array<string, string>, list<int>}>
     */
    public static function searches(): array
    {
        return [
            'only its type, highest number first' => [[], [4, 3, 2, 1]],
            'the dates of the legacy search' => [['fecha_inicial' => '2024-01-01', 'fecha_final' => '2024-12-31'], [2]],
            'the exact number ignores the rest' => [['numero' => '1', 'texto' => 'X', 'estado' => '1', 'fecha_inicial' => '2025-01-01'], [1]],
            'the text looks in every date' => [['texto' => 'cierre', 'fecha_inicial' => '2025-01-01'], [3, 2, 1]],
            'the exact value adds to the others' => [['valor' => '150.75', 'fecha_final' => '2025-12-31'], [3]],
            'a status' => [['estado' => '0'], [1]],
            'a page' => [['por_pagina' => '25', 'pagina' => '9'], [4, 3, 2, 1]],
        ];
    }

    public function test_it_counts_each_status_without_looking_at_the_chosen_one(): void
    {
        $totals = $this->repository()->statusTotals(new CierreSearch(status: '0'));

        $this->assertSame(['count' => 3, 'amount' => 160.75], $totals['1']);
        $this->assertSame(['count' => 1, 'amount' => 0.0], $totals['0']);
        $this->assertSame(['count' => 0, 'amount' => 0.0], $totals['2']);
    }

    private function repository(): CierreRepository
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES
            (1, 13, '2023-12-31', 'CIERRE 2023', 0, 0, 0, 0, '0'), (2, 13, '2024-12-31', 'CIERRE 2024', 0, 0, 0, 0, '1'),
            (3, 13, '2025-12-31', 'CIERRE 2025', 0, 0, 0, 0, '1'), (4, 13, '2025-12-31', 'TRASLADO SALDOS PREDIAL', 0, 0, 0, 0, '1'),
            (3, 31, '2025-06-30', 'CIERRE DE COSTOS', 0, 0, 0, 0, '1')");
        foreach ([[13, 2, 10], [13, 3, 100.5], [13, 3, 50.25], [31, 3, 999]] as [$type, $number, $debit]) {
            $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES ('{$type} {$number}', '4', '1', '01', '', '', {$debit}, 0, '1', '2025', {$type}, {$number}, 0, 0, '')");
        }

        return new CierreRepository($this->throwawayConnection(), 13);
    }
}
