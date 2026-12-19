<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\BusquedaRegistroContratoFilters;
use Modules\Contratacion\RegistroContrato\BusquedaRegistroContratoQuery;
use Modules\Contratacion\RegistroContrato\RegistroContratoEncontrado;
use PHPUnit\Framework\TestCase;

final class BusquedaRegistroContratoQueryTest extends TestCase
{
    use RegistroContratoDatabase;

    public function test_it_lists_every_year_and_state_newest_id_first(): void
    {
        $this->registroDatabase();
        $this->thirdParty('900123', 'PAPELERIA SAS');
        $first = $this->registration(4, ['cdp' => 10, 'valor' => 300.456, 'fecha' => '2026-03-05']);
        $this->registration(9, ['vigencia' => '2025', 'fecha' => '2025-06-01']);
        $this->registration(5, ['estado' => 'N']);
        $requestId = (int) $this->db->table('plan_solicitud_cdp')->insertGetId(['numero_acto' => 45]);
        $this->db->table('ccpet_solicitud_cdp')->insert(['id_solicitud_cdp' => $requestId, 'vigencia' => '2026', 'consecutivo' => 10]);

        $rows = $this->search(new BusquedaRegistroContratoFilters(perPage: null));

        $this->assertSame(['2026-5', '2025-9', '2026-4'], array_map(fn (RegistroContratoEncontrado $row): string => $row->fiscalYear.'-'.$row->number, $rows));
        $this->assertSame([
            'id' => $first, 'fiscalYear' => '2026', 'number' => 4, 'principalNumber' => '', 'date' => '05/03/2026', 'cdp' => 10, 'contractNumber' => 'C-4',
            'actNumber' => '45', 'secopCode' => 'S-4', 'thirdParty' => '900123', 'thirdPartyName' => 'PAPELERIA SAS', 'purpose' => 'Objeto 4', 'value' => 300.46, 'status' => 'S',
        ], $rows[2]->toArray());
    }

    public function test_an_addition_shows_its_principal_number(): void
    {
        $this->registroDatabase();
        $principal = $this->registration(1);
        $addition = $this->registration(2, ['es_adicion' => 1]);
        $this->db->table('ccp_registro_contrato_adiciones')->insert(['registro_id' => $addition, 'registro_id_principal' => $principal, 'cdp' => 2]);

        $rows = $this->search(new BusquedaRegistroContratoFilters(isAddition: true, perPage: null));

        $this->assertSame([[2, '1']], array_map(fn (RegistroContratoEncontrado $row): array => [$row->number, $row->principalNumber], $rows));
        $this->assertSame([1], array_map(fn (RegistroContratoEncontrado $row): int => $row->number, $this->search(new BusquedaRegistroContratoFilters(isAddition: false, perPage: null))));
    }

    public function test_a_third_party_missing_from_terceros_is_listed_and_names_are_matched_with_spaces(): void
    {
        $this->registroDatabase();
        $this->thirdParty('1006', '', ['nombre1' => 'JUAN', 'apellido1' => 'PEREZ']);
        $this->registration(1, ['tercero' => '1006']);
        $this->registration(2, ['tercero' => '404']);

        $this->assertSame([2, 1], $this->numbers(new BusquedaRegistroContratoFilters(perPage: null)));
        $this->assertSame([1], $this->numbers(new BusquedaRegistroContratoFilters(thirdParty: 'juan perez', perPage: null)));
        $this->assertSame([2], $this->numbers(new BusquedaRegistroContratoFilters(thirdParty: '40', perPage: null)));
        $this->assertSame('JUAN PEREZ', $this->search(new BusquedaRegistroContratoFilters(thirdParty: '1006', perPage: null))[0]->thirdPartyName);
    }

    public function test_number_and_contract_match_their_start_cdp_its_whole_number_and_texts_any_part(): void
    {
        $this->registroDatabase();
        $this->registration(14, ['contrato' => 'CPS-14', 'cdp' => 31, 'secop_codigo' => 'CO1.PCCNTR.55', 'objeto' => 'Compra de papel']);
        $this->registration(41, ['contrato' => 'OBRA-41', 'cdp' => 3]);

        $this->assertSame([14], $this->numbers(new BusquedaRegistroContratoFilters(number: '1', perPage: null)));
        $this->assertSame([41], $this->numbers(new BusquedaRegistroContratoFilters(contract: 'OBRA', perPage: null)));
        $this->assertSame([], $this->numbers(new BusquedaRegistroContratoFilters(contract: '41', perPage: null)));
        $this->assertSame([41], $this->numbers(new BusquedaRegistroContratoFilters(cdp: 3, perPage: null)));
        $this->assertSame([14], $this->numbers(new BusquedaRegistroContratoFilters(secopCode: 'pccntr', perPage: null)));
        $this->assertSame([14], $this->numbers(new BusquedaRegistroContratoFilters(purpose: 'papel', perPage: null)));
    }

    public function test_the_dates_apply_with_both_ends_and_the_total_counts_every_row(): void
    {
        $this->registroDatabase();
        foreach (['2026-01-10', '2026-02-10', '2026-03-10'] as $index => $date) {
            $this->registration($index + 1, ['fecha' => $date]);
        }

        $result = (new BusquedaRegistroContratoQuery($this->db))->search(new BusquedaRegistroContratoFilters(dateFrom: '2026-02-01', dateTo: '2026-03-31', perPage: 1, page: 2));

        $this->assertSame([2, [2]], [$result['total'], array_map(fn (RegistroContratoEncontrado $row): int => $row->number, $result['rows'])]);
        $this->assertSame([3, 2, 1], $this->numbers(new BusquedaRegistroContratoFilters(dateFrom: '2026-02-01', perPage: null)));
    }

    public function test_the_filters_read_the_screen_fields(): void
    {
        $filters = BusquedaRegistroContratoFilters::fromInput(['number' => '1.2', 'cdp' => 'x7', 'is_addition' => '0', 'date_from' => '2026-01-01', 'date_to' => 'mañana', 'per_page' => '', 'page' => '0']);

        $this->assertSame(['12', 7, false, '2026-01-01', null, null, 1], [$filters->number, $filters->cdp, $filters->isAddition, $filters->dateFrom, $filters->dateTo, $filters->perPage, $filters->page]);
    }

    /**
     * @return list<RegistroContratoEncontrado>
     */
    private function search(BusquedaRegistroContratoFilters $filters): array
    {
        return (new BusquedaRegistroContratoQuery($this->db))->search($filters)['rows'];
    }

    /**
     * @return list<int>
     */
    private function numbers(BusquedaRegistroContratoFilters $filters): array
    {
        return array_map(fn (RegistroContratoEncontrado $row): int => $row->number, $this->search($filters));
    }
}
