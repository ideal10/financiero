<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\DistribucionConpes;

use Modules\Presupuesto\DistribucionConpes\DistribucionConpesSearch;
use PHPUnit\Framework\TestCase;

/**
 * Lo que leían ccp-buscadistribucionconpes.php y la edición.
 */
final class DistribucionConpesRepositoryTest extends TestCase
{
    use ConpesTables;

    public function test_the_search_lists_every_state_newest_first_with_its_value(): void
    {
        $con = $this->conpesDatabase();
        $this->create($con);
        $this->create($con, ['concepto' => 'AJUSTE ABRIL', 'fecha' => '2026-04-02']);
        $this->recorder($con)->annul(1, 'REGISTRADO DOS VECES', $this->guard($con), $this->audit());

        $result = $this->repository()->search(new DistribucionConpesSearch());

        $this->assertSame(2, $result['total']);
        $this->assertSame([
            ['number' => 2, 'date' => '2026-04-02', 'concept' => 'AJUSTE ABRIL', 'value' => 1500.0, 'status' => 'S', 'status_label' => 'Activo'],
            ['number' => 1, 'date' => '2026-03-10', 'concept' => 'DISTRIBUCION CONPES MARZO', 'value' => 1500.0, 'status' => 'N', 'status_label' => 'Anulado'],
        ], $result['rows']);
    }

    public function test_the_search_filters_by_exact_number_text_dates_and_state(): void
    {
        $con = $this->conpesDatabase();
        foreach (range(1, 10) as $day) {
            $this->create($con, ['fecha' => sprintf('2026-03-%02d', $day), 'concepto' => $day === 10 ? 'AJUSTE' : 'MARZO '.$day]);
        }

        $numbers = fn (array $input): array => array_column($this->repository()->search(DistribucionConpesSearch::fromInput($input))['rows'], 'number');

        $this->assertSame([1], $numbers(['numero' => '1']));
        $this->assertSame([10], $numbers(['texto' => 'just']));
        $this->assertSame([3, 2], $numbers(['fecha_inicial' => '2026-03-02', 'fecha_final' => '2026-03-03']));
        $this->assertSame([], $numbers(['estado' => 'N']));
        $this->assertCount(4, $numbers(['por_pagina' => '4', 'pagina' => '2']));
    }

    public function test_find_reads_the_lines_in_saved_order_with_names_and_the_voucher(): void
    {
        $con = $this->conpesDatabase();
        $this->create($con, ['lineas' => json_encode([
            ['tipo' => 'D', 'ingreso' => '53', 'tercero' => '800', 'centro_costo' => '02', 'valor' => '100'],
            ['tipo' => 'A', 'ingreso' => '50', 'tercero' => '899999001', 'centro_costo' => '01', 'valor' => '1000'],
        ])]);

        $document = $this->repository()->find(1);

        $this->assertNotNull($document);
        $this->assertSame('DISTRIBUCION CONPES MARZO', $document->concept);
        $this->assertSame('2026', $document->fiscalYear);
        $this->assertSame(1100.0, $document->total());
        $this->assertSame(
            ['movement' => 'D', 'movement_label' => 'Disminuye', 'income' => '53', 'income_name' => 'SGP GRATUIDAD', 'third_party' => '800', 'third_party_name' => 'JUAN PEREZ', 'cost_center' => '02', 'cost_center_name' => 'CONCEJO', 'value' => 100.0],
            $document->lines[0],
        );
        $this->assertSame('50', $document->lines[1]['income']);
        $this->assertCount(6, $document->entries);
        $this->assertSame(['account' => '133704001', 'name' => 'SGP EDUCACION POR COBRAR'], array_intersect_key($document->entries[4], ['account' => 0, 'name' => 0]));
        $this->assertNull($this->repository()->find(5));
    }

    public function test_neighbors(): void
    {
        $con = $this->conpesDatabase();
        $con->query("INSERT INTO presuconpes (id_conpes, nombre_conpes, fecha, tipo_conpes, vigencia, estado) VALUES (3, 'A', '2026-01-01', '', '2026', 'S'), (8, 'B', '2026-01-01', '', '2026', 'N'), (12, 'C', '2026-01-01', '', '2026', 'S')");

        $this->assertSame(['previous' => 3, 'next' => 12], $this->repository()->neighbors(8));
        $this->assertSame(['previous' => null, 'next' => 3], $this->repository()->neighbors(1));
    }
}
