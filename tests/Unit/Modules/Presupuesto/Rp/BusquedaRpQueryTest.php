<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\BusquedaRpFilters;
use Modules\Presupuesto\Rp\BusquedaRpQuery;
use Modules\Presupuesto\Rp\RpEncontrado;
use PHPUnit\Framework\TestCase;

final class BusquedaRpQueryTest extends TestCase
{
    use RpBasicoDatabase;

    public function test_it_lists_the_201_rps_of_every_year_newest_number_first(): void
    {
        $this->rpDatabase();
        $this->seedThirdParty('900123', 'PAPELERIA SAS');
        $this->rp(4, ['idcdp' => 10, 'tercero' => '900123', 'detalle' => 'Papelería', 'valor' => 300.456, 'fecha' => '2026-03-05']);
        $this->rp(4, ['tipo_mov' => '401']);
        $this->rp(7, ['vigencia' => '2025']);
        $this->rp(5, ['estado' => 'N']);

        $rows = $this->search(new BusquedaRpFilters(perPage: null));

        $this->assertSame(['2025-7', '2026-5', '2026-4'], array_map(fn (RpEncontrado $rp): string => $rp->fiscalYear.'-'.$rp->number, $rows));
        $this->assertSame(
            ['fiscalYear' => '2026', 'number' => 4, 'cdp' => 10, 'date' => '05/03/2026', 'thirdParty' => '900123', 'thirdPartyName' => 'PAPELERIA SAS', 'value' => 300.46, 'status' => 'S', 'purpose' => 'Papelería'],
            $rows[2]->toArray(),
        );
    }

    public function test_the_text_matches_part_of_the_cdp_or_the_purpose_within_the_other_filters(): void
    {
        $this->rpDatabase();
        $this->rp(1, ['idcdp' => 120]);
        $this->rp(2, ['detalle' => 'Compra de papel']);
        $this->rp(3, ['detalle' => 'Papel', 'fecha' => '2025-12-31', 'vigencia' => '2025']);
        $this->rp(4, ['detalle' => 'papel', 'tipo_mov' => '402']);
        $this->rp(5, ['detalle' => 'papel', 'estado' => 'N']);

        $this->assertSame([1], $this->numbers(new BusquedaRpFilters('12', perPage: null)));
        $this->assertSame([2], $this->numbers(new BusquedaRpFilters('PAPEL', dateFrom: '2026-01-01', dateTo: '2026-12-31', status: 'S', perPage: null)));
    }

    public function test_the_third_party_matches_its_document_or_its_names_joined_by_spaces(): void
    {
        $this->rpDatabase();
        $this->seedThirdParty('1006', '', '', 1);
        $this->db->table('terceros')->where('cedulanit', '1006')->update(['nombre1' => 'JUAN', 'apellido1' => 'PEREZ']);
        $this->seedThirdParty('900123', 'PAPELERIA SAS', '', 2);
        $this->rp(1, ['tercero' => '1006']);
        $this->rp(2, ['tercero' => '900123']);

        $this->assertSame([1], $this->numbers(new BusquedaRpFilters(thirdParty: 'juan perez', perPage: null)));
        $this->assertSame([2], $this->numbers(new BusquedaRpFilters(thirdParty: '9001', perPage: null)));
        $this->assertSame('JUAN  PEREZ ', $this->search(new BusquedaRpFilters(thirdParty: '1006', perPage: null))[0]->thirdPartyName);
    }

    public function test_an_rp_whose_third_party_is_not_registered_is_listed_without_a_name(): void
    {
        $this->rpDatabase();
        $this->rp(1, ['tercero' => '404']);

        $rows = $this->search(new BusquedaRpFilters(thirdParty: '404', perPage: null));

        $this->assertSame([1, ''], [$rows[0]->number, $rows[0]->thirdPartyName]);
    }

    public function test_the_number_matches_any_part_and_the_total_counts_every_filtered_row(): void
    {
        $this->rpDatabase();
        foreach ([4, 14, 40, 5] as $number) {
            $this->rp($number);
        }

        $result = (new BusquedaRpQuery($this->db))->search(new BusquedaRpFilters(number: '4', perPage: 2, page: 2));

        $this->assertSame([3, [4]], [$result['total'], array_map(fn (RpEncontrado $rp): int => $rp->number, $result['rows'])]);
    }



    /**
     * @param  array<string, int|float|string>  $values
     */
    private function rp(int $number, array $values = []): void
    {
        $this->seed('ccpetrp', [
            'vigencia' => '2026', 'consvigencia' => $number, 'idcdp' => 1, 'estado' => 'S', 'fecha' => '2026-03-01', 'tercero' => '',
            'valor' => 100, 'saldo' => 0, 'contrato' => '', 'vigenciacdp' => '2026', 'tipo_mov' => '201', 'detalle' => '', 'user' => '',
            'supervisor' => '', ...$values,
        ]);
    }


    /**
     * @return list<RpEncontrado>
     */
    private function search(BusquedaRpFilters $filters): array
    {
        return (new BusquedaRpQuery($this->db))->search($filters)['rows'];
    }

    /**
     * @return list<int>
     */
    private function numbers(BusquedaRpFilters $filters): array
    {
        return array_map(fn (RpEncontrado $rp): int => $rp->number, $this->search($filters));
    }
}
