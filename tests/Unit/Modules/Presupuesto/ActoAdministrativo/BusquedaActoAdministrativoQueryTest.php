<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ActoAdministrativo;

use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoRepository;
use Modules\Presupuesto\ActoAdministrativo\BusquedaActoAdministrativoFilters;
use Modules\Presupuesto\ActoAdministrativo\BusquedaActoAdministrativoQuery;
use PHPUnit\Framework\TestCase;

final class BusquedaActoAdministrativoQueryTest extends TestCase
{
    use ActoAdministrativoDatabase;

    public function test_it_lists_the_acts_in_the_date_range_newest_id_first(): void
    {
        $this->actoDatabase();
        $first = $this->act(5, ['fecha' => '2026-01-15']);
        $second = $this->act(6, ['fecha' => '2026-02-15', 'estado' => 'N']);
        $this->act(7, ['fecha' => '2025-12-31']);

        $result = $this->search(['date_from' => '2026-01-01', 'date_to' => '2026-12-31']);

        $this->assertSame([$second, $first], array_map(fn (ActoAdministrativo $act): int => $act->id, $result['rows']));
        $this->assertSame([2, 1], [$result['total'], $result['pages']]);
        $this->assertSame('Anulado', $result['rows'][0]->statusName());
    }

    public function test_the_text_matches_the_start_of_the_description_or_the_number_and_the_status_filters(): void
    {
        $this->actoDatabase();
        $byText = $this->act(5, ['numero_acuerdo' => 'Traslado de gastos']);
        $this->act(6, ['numero_acuerdo' => 'Un traslado más']);
        $byNumber = $this->act(31, ['numero_acuerdo' => 'Adición']);
        $this->act(40, ['numero_acuerdo' => 'Traslado anulado', 'estado' => 'N']);

        $ids = fn (array $input): array => array_map(fn (ActoAdministrativo $act): int => $act->id, $this->search($input)['rows']);

        $this->assertSame([$byText], $ids(['text' => 'traslado', 'status' => 'S']));
        $this->assertSame([$byNumber], $ids(['text' => '31']));
        $this->assertSame([], $ids(['text' => '%']));
    }

    public function test_it_pages_the_results_and_lists_every_act_with_an_empty_page_size(): void
    {
        $this->actoDatabase();
        foreach (range(1, 30) as $number) {
            $this->act($number);
        }

        $page = $this->search(['per_page' => '25', 'page' => '2']);
        $all = $this->search(['per_page' => '']);

        $this->assertSame([5, 30, 2], [count($page['rows']), $page['total'], $page['pages']]);
        $this->assertCount(30, $all['rows']);
    }

    public function test_the_repository_finds_an_act_and_its_neighbours(): void
    {
        $this->actoDatabase();
        $first = $this->act(1);
        $second = $this->act(2, ['tipo' => 'I', 'valorinicial' => 900, 'tipo_acto_adm' => 2]);
        $third = $this->act(3);
        $repository = new ActoAdministrativoRepository($this->db);

        $act = $repository->find($second);
        $this->assertSame(['Por resolución', 'Inicial', 900.0, true], [$act->actTypeName(), $act->agreementTypeName(), $act->initial, $act->isInitial()]);
        $this->assertSame([$first, $third, null, $third], [$repository->previousId($second), $repository->nextId($second), $repository->previousId($first), $repository->lastId()]);
        $this->assertNull($repository->find(99));
    }

    public function test_the_filters_fall_back_to_the_year_so_far_and_known_values(): void
    {
        $filters = BusquedaActoAdministrativoFilters::fromInput(['date_from' => 'x', 'status' => 'Z', 'per_page' => '7', 'page' => '-3'], '2026-12-19');

        $this->assertSame(['2026-01-01', '2026-12-19', '', 25, 1], [$filters->dateFrom, $filters->dateTo, $filters->status, $filters->perPage, $filters->page]);
    }

    /**
     * @param  array<string, string>  $input
     * @return array{rows: list<ActoAdministrativo>, total: int, pages: int}
     */
    private function search(array $input): array
    {
        return (new BusquedaActoAdministrativoQuery($this->db))->search(BusquedaActoAdministrativoFilters::fromInput([
            'date_from' => '2026-01-01', 'date_to' => '2026-12-31', ...$input,
        ], '2026-12-19'));
    }
}
