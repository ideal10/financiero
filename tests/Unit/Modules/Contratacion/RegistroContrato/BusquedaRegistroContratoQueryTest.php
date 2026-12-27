<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\BusquedaRegistroContratoQuery;
use Modules\Contratacion\RegistroContrato\RegistroContratoEncontrado;
use Modules\Contratacion\RegistroContrato\RegistroContratoSearch;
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

        $rows = $this->search(new RegistroContratoSearch(perPage: null));

        $this->assertSame(['2026-5', '2025-9', '2026-4'], array_map(fn (RegistroContratoEncontrado $row): string => $row->fiscalYear.'-'.$row->number, $rows));
        $this->assertSame([
            'id' => $first, 'fiscalYear' => '2026', 'number' => 4, 'principalNumber' => '', 'date' => '05/03/2026', 'cdp' => 10, 'contractNumber' => 'C-4',
            'actNumber' => '45', 'secopCode' => 'S-4', 'thirdParty' => '900123', 'thirdPartyName' => 'PAPELERIA SAS', 'purpose' => 'Objeto 4', 'value' => 300.46, 'status' => 'S',
            'rps' => '', 'statusName' => 'Pendiente de RP',
        ], $rows[2]->toArray());
    }

    public function test_an_addition_shows_its_principal_number(): void
    {
        $this->registroDatabase();
        $principal = $this->registration(1);
        $addition = $this->registration(2, ['es_adicion' => 1]);
        $this->db->table('ccp_registro_contrato_adiciones')->insert(['registro_id' => $addition, 'registro_id_principal' => $principal, 'cdp' => 2]);

        $rows = $this->search(new RegistroContratoSearch(additions: RegistroContratoSearch::ONLY_ADDITIONS));

        $this->assertSame([[2, '1']], array_map(fn (RegistroContratoEncontrado $row): array => [$row->number, $row->principalNumber], $rows));
        $this->assertSame([1], $this->numbers(new RegistroContratoSearch(additions: RegistroContratoSearch::WITHOUT_ADDITIONS)));
    }

    public function test_a_third_party_missing_from_terceros_is_listed_and_names_are_matched_with_spaces(): void
    {
        $this->registroDatabase();
        $this->thirdParty('1006', '', ['nombre1' => 'JUAN', 'apellido1' => 'PEREZ']);
        $this->registration(1, ['tercero' => '1006']);
        $this->registration(2, ['tercero' => '404404']);

        $this->assertSame([2, 1], $this->numbers(new RegistroContratoSearch()));
        $this->assertSame([1], $this->numbers(new RegistroContratoSearch(text: 'juan perez')));
        $this->assertSame([2], $this->numbers(new RegistroContratoSearch(text: '4404')));
        $this->assertSame('JUAN PEREZ', $this->search(new RegistroContratoSearch(text: '1006'))[0]->thirdPartyName);
    }

    public function test_the_text_matches_any_part_of_the_purpose_the_contract_and_the_secop_code_in_every_date(): void
    {
        $this->registroDatabase();
        $this->registration(14, ['contrato' => 'CPS-14', 'secop_codigo' => 'CO1.PCCNTR.55', 'objeto' => 'Compra de papel']);
        $this->registration(41, ['contrato' => 'OBRA-41']);

        $this->assertSame([14], $this->numbers(new RegistroContratoSearch(text: 'papel', dateFrom: '2027-01-01')));
        $this->assertSame([14], $this->numbers(new RegistroContratoSearch(text: 'pccntr')));
        $this->assertSame([41], $this->numbers(new RegistroContratoSearch(text: 'bra-4')));
    }

    public function test_the_exact_number_finds_only_that_registration_of_each_year_without_the_other_filters(): void
    {
        $this->registroDatabase();
        $this->registration(1, ['vigencia' => '2025', 'fecha' => '2025-02-01']);
        $this->registration(1, ['estado' => 'N']);
        $this->registration(14);

        $search = new RegistroContratoSearch(text: 'nada', status: 'S', dateFrom: '2027-01-01', number: 1, cdp: 99);

        $this->assertSame(['2026', '2025'], array_map(fn (RegistroContratoEncontrado $row): string => $row->fiscalYear, $this->search($search)));
    }

    public function test_it_finds_by_cdp_and_active_rp_in_every_date_and_shows_the_rps(): void
    {
        $this->registroDatabase();
        $this->registration(1, ['cdp' => 31, 'estado' => 'A']);
        $this->registration(2, ['cdp' => 3]);
        foreach ([[12, 31, 'S', '2026'], [9, 31, 'S', '2026'], [13, 31, 'N', '2026'], [14, 3, 'R', '2026'], [15, 3, 'S', '2025']] as [$rp, $cdp, $status, $year]) {
            $this->db->table('ccpetrp')->insert(['vigencia' => $year, 'consvigencia' => $rp, 'idcdp' => $cdp, 'estado' => $status, 'fecha' => $year.'-04-01']);
        }

        $rows = $this->search(new RegistroContratoSearch());

        $this->assertSame([[2, ''], [1, '9, 12']], array_map(fn (RegistroContratoEncontrado $row): array => [$row->number, $row->rps], $rows));
        $this->assertSame([2], $this->numbers(new RegistroContratoSearch(dateFrom: '2027-01-01', cdp: 3)));
        $this->assertSame([1], $this->numbers(new RegistroContratoSearch(dateFrom: '2027-01-01', rp: 12)));
        $this->assertSame([[], [], []], [$this->numbers(new RegistroContratoSearch(rp: 13)), $this->numbers(new RegistroContratoSearch(rp: 14)), $this->numbers(new RegistroContratoSearch(rp: 15))]);
    }

    public function test_dates_value_and_pages_and_the_status_totals_ignore_the_status(): void
    {
        $this->registroDatabase();
        foreach (['2026-01-10' => 'S', '2026-02-10' => 'S', '2026-03-10' => 'A', '2026-04-10' => 'N'] as $date => $status) {
            $this->registration((int) substr($date, 5, 2), ['fecha' => $date, 'estado' => $status, 'valor' => 100.5]);
        }
        $query = new BusquedaRegistroContratoQuery($this->db);
        $page = $query->search(new RegistroContratoSearch(dateFrom: '2026-02-01', page: 2, perPage: 2));

        $this->assertSame([3, [2]], [$page['total'], array_map(fn (RegistroContratoEncontrado $row): int => $row->number, $page['rows'])]);
        $this->assertSame([2, 1], $this->numbers(new RegistroContratoSearch(dateTo: '2026-02-28')));
        $this->assertSame([2, 1], $this->numbers(new RegistroContratoSearch(status: 'S', value: '100.50')));
        $this->assertSame([], $this->numbers(new RegistroContratoSearch(value: '100')));
        $this->assertSame(
            ['S' => ['count' => 1, 'amount' => 100.5], 'A' => ['count' => 1, 'amount' => 100.5], 'N' => ['count' => 1, 'amount' => 100.5]],
            $query->statusTotals(new RegistroContratoSearch(status: 'N', dateFrom: '2026-02-01')),
        );
    }

    /**
     * @return list<RegistroContratoEncontrado>
     */
    private function search(RegistroContratoSearch $search): array
    {
        return (new BusquedaRegistroContratoQuery($this->db))->search($search)['rows'];
    }

    /**
     * @return list<int>
     */
    private function numbers(RegistroContratoSearch $search): array
    {
        return array_map(fn (RegistroContratoEncontrado $row): int => $row->number, $this->search($search));
    }
}
