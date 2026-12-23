<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\IngresosInternos\LiquidacionSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionRepositoryTest extends TestCase
{
    use LiquidacionTables;

    /**
     * @param  array<string, string>  $input
     * @param  list<int>  $numbers
     */
    #[DataProvider('searches')]
    public function test_the_search_finds(array $input, array $numbers, float $amount): void
    {
        $this->settlementDatabase();

        $found = $this->repository()->search(LiquidacionSearch::fromInput($input));

        $this->assertSame($numbers, array_column($found['rows'], 'number'));
        $this->assertSame([count($numbers), $amount], [$found['total'], $found['amount']]);
    }

    /**
     * @return array<string, array{array<string, string>, list<int>, float}>
     */
    public static function searches(): array
    {
        return [
            'todas, sin las reversiones' => [[], [16, 15, 14, 13, 12, 11, 10], 1850.5],
            'por fechas' => [['fecha_inicial' => '2026-03-02', 'fecha_final' => '2026-03-03'], [12, 11], 600.0],
            'el texto no mira las fechas' => [['texto' => 'arriendo', 'fecha_inicial' => '2030-01-01'], [10], 1000.5],
            'por número' => [['texto' => '14'], [14], 0.0],
            'por documento' => [['texto' => '8925'], [13], 200.0],
            'por nombre' => [['texto' => 'ana perez'], [11], 500.0],
            'un % no es comodín' => [['texto' => '%'], [], 0.0],
            'activas, sin las que ya tienen recaudo' => [['estado' => 'S'], [16, 11, 10], 1550.5],
            'pagadas, con las que ya tienen recaudo' => [['estado' => 'P'], [13, 12], 300.0],
            'anuladas' => [['estado' => 'N'], [14], 0.0],
            'por número exacto' => [['numero' => '14'], [14], 0.0],
            'el número exacto no busca los que empiezan igual' => [['numero' => '1'], [], 0.0],
            'con el número exacto los demás filtros no cuentan' => [['numero' => '10', 'texto' => 'copias', 'valor' => '3', 'estado' => 'N', 'fecha_inicial' => '2030-01-01'], [10], 1000.5],
            'por valor, con comas' => [['valor' => '1,000.50'], [10], 1000.5],
            'por valor, en unas fechas' => [['valor' => '500', 'fecha_final' => '2026-03-01'], [], 0.0],
            'por valor y texto' => [['valor' => '200', 'texto' => 'otro tercero'], [13], 200.0],
            'reversadas' => [['estado' => 'R'], [15], 0.0],
        ];
    }

    public function test_the_totals_by_status_use_the_other_filters_but_not_the_status(): void
    {
        $this->settlementDatabase();
        $totals = fn (array $input): array => array_map(static fn (array $status): array => array_values($status), $this->repository()->statusTotals(LiquidacionSearch::fromInput($input)));

        // La 13, activa con recaudo, cuenta como pagada.
        $this->assertSame(['S' => [3, 1550.5], 'P' => [2, 300.0], 'N' => [1, 300.0], 'R' => [1, 400.0]], $totals(['estado' => 'N']));
        $this->assertSame(['S' => [0, 0.0], 'P' => [1, 200.0], 'N' => [0, 0.0], 'R' => [0, 0.0]], $totals(['valor' => '200']));
    }

    public function test_the_search_goes_by_pages_with_the_total_of_all(): void
    {
        $this->settlementDatabase();

        $found = $this->repository()->search(LiquidacionSearch::fromInput(['pagina' => '2', 'por_pagina' => '3']));

        $this->assertSame([13, 12, 11], array_column($found['rows'], 'number'));
        $this->assertSame([7, 1850.5], [$found['total'], $found['amount']]);
        $this->assertSame(
            ['number' => 13, 'date' => '2026-03-04', 'concept' => 'CON RECAUDO ACTIVO', 'third_party' => '8925', 'third_party_name' => 'OTRO TERCERO', 'payment' => 'CSF', 'value' => 200.0, 'status' => 'S', 'status_label' => 'Pagada', 'collection' => 2],
            $found['rows'][0],
        );
    }

    public function test_it_reads_a_settlement_with_its_incomes_and_voucher(): void
    {
        $con = $this->settlementDatabase();
        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());

        $settlement = $this->repository()->find($number)?->toArray();

        $this->assertNotNull($settlement);
        // El nombre es el del documento exacto, no el del 8925, que empieza igual.
        $this->assertSame(['892', 'DEPARTAMENTO DEL META'], [$settlement['third_party'], $settlement['third_party_name']]);
        $this->assertSame([1000.5, 'CSF', true, 'Pendiente de recaudo'], [$settlement['total'], $settlement['payment'], $settlement['accounted'], $settlement['status_label']]);
        $this->assertSame(
            ['income' => '14', 'income_name' => 'Copias', 'section' => '21', 'section_name' => 'FONDO LOCAL', 'source' => '1.2.3', 'source_name' => 'RECURSOS PROPIOS', 'value' => 400.25],
            $settlement['lines'][1],
        );
        $this->assertSame([['1306', 'CUENTAS POR COBRAR', 600.25, 0.0], ['4110', 'ARRENDAMIENTOS', 0.0, 600.25]], array_map(static fn (array $entry): array => [$entry['account'], $entry['name'], $entry['debit'], $entry['credit']], $settlement['accounting_entries']));
        $this->assertSame([600.25, 600.25], [$settlement['debit_total'], $settlement['credit_total']]);
        $this->assertNull($this->repository()->find(99));
    }

    #[DataProvider('changeable')]
    public function test_it_says_whether_it_can_change(int $number, bool $canChange, string $label, ?int $collection): void
    {
        $this->settlementDatabase();

        $settlement = $this->repository()->find($number);

        $this->assertSame([$canChange, $label, $collection], [$settlement?->canChange(), $settlement?->toArray()['status_label'], $settlement?->collection]);
    }

    /**
     * @return array<string, array{int, bool, string, int|null}>
     */
    public static function changeable(): array
    {
        return [
            'activa' => [10, true, 'Pendiente de recaudo', null],
            'pagada' => [12, false, 'Pagada', 1],
            'activa con recaudo' => [13, false, 'Pagada', 2],
            'anulada' => [14, false, 'Anulada', null],
            'reversada' => [15, false, 'Reversada', null],
            'con su recaudo anulado' => [16, true, 'Pendiente de recaudo', null],
        ];
    }

    public function test_the_accounting_is_read_from_the_concept_and_a_blank_payment_is_ssf(): void
    {
        $this->settlementDatabase();

        $unaccounted = $this->repository()->find(11)?->toArray();

        $this->assertSame([false, 'COPIAS', 'SSF'], [$unaccounted['accounted'] ?? null, $unaccounted['concept'] ?? null, $unaccounted['payment'] ?? null]);
        $this->assertSame('SSF', $this->repository()->find(12)?->paymentLabel());
    }

    public function test_legacy_quirk_a_line_whose_income_no_longer_exists_is_not_shown(): void
    {
        $con = $this->settlementDatabase();
        $con->query("DELETE FROM tesoingresos WHERE codigo = '14'");

        $this->assertSame(['13'], array_column($this->repository()->find(10)?->toArray()['lines'] ?? [], 'income'));
    }

    public function test_the_neighbors_and_the_latest(): void
    {
        $this->settlementDatabase();

        $this->assertSame(['previous' => null, 'next' => 11], $this->repository()->neighbors(10));
        $this->assertSame(['previous' => 15, 'next' => null], $this->repository()->neighbors(16));
        $this->assertSame(16, $this->repository()->latest());
    }
}
