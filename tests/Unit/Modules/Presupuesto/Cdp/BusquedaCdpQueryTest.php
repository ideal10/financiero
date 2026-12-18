<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\BusquedaCdpFilters;
use Modules\Presupuesto\Cdp\BusquedaCdpQuery;
use Modules\Presupuesto\Cdp\CdpEncontrado;
use PHPUnit\Framework\TestCase;

final class BusquedaCdpQueryTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_it_lists_the_201_cdps_of_every_year_newest_number_first_with_their_balance(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 2, 'fecha' => '2026-02-10', 'valor' => 1000.004, 'saldo' => 1000, 'solicita' => 'Hacienda', 'objeto' => 'Papel']);
        $this->seedCdpHeader(['consvigencia' => 2, 'tipo_mov' => '401']);
        $this->seedCdpHeader(['consvigencia' => 9, 'vigencia' => 2025]);
        $this->seedCdpLine(['consvigencia' => 2, 'valor' => 600]);
        $this->seedCdpLine(['consvigencia' => 2, 'valor' => 400]);
        $this->seedCdpLine(['consvigencia' => 2, 'valor' => 100, 'tipo_mov' => '402']);

        $result = (new BusquedaCdpQuery($this->db))->search(new BusquedaCdpFilters(perPage: null));

        $this->assertSame(2, $result['total']);
        $this->assertSame(['2025|9', '2026|2'], array_map(fn (CdpEncontrado $row): string => $row->fiscalYear.'|'.$row->number, $result['rows']));
        $this->assertEquals(
            new CdpEncontrado('2026', 2, '10/02/2026', 1000.0, 'S', 'Hacienda', 'Papel', 1000.0, 900.0, false),
            $result['rows'][1],
        );
    }

    public function test_the_balance_subtracts_each_201_rp_of_the_same_year_without_date_or_state_filter(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 5, 'valor' => 1000]);
        $this->seedCdpLine(['consvigencia' => 5, 'valor' => 1000]);
        $this->seedRp(1, 5, '201', '2027-05-01', 300);
        $this->seedRp(1, 5, '401', '2027-05-02', 50);
        $this->seedRp(2, 5, '201', '2026-01-01', 200, ['estado' => 'N']);
        $this->seed('ccpetrp', [
            'vigencia' => '2025', 'consvigencia' => 3, 'idcdp' => 5, 'estado' => 'S', 'fecha' => '2025-01-01', 'tercero' => '', 'valor' => 1,
            'saldo' => 1, 'contrato' => '', 'vigenciacdp' => '2025', 'tipo_mov' => '201', 'detalle' => '', 'user' => '', 'supervisor' => '',
        ]);

        $query = new BusquedaCdpQuery($this->db);

        $this->assertSame(550.0, $query->balance('2026', 5));
        $this->assertSame(550.0, $query->search(new BusquedaCdpFilters())['rows'][0]->balance);
    }

    public function test_a_cdp_is_spent_only_when_its_balance_is_exactly_zero(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 1, 'valor' => 100]);
        $this->seedCdpLine(['consvigencia' => 1, 'valor' => 100]);
        $this->seedRp(1, 1, '201', '2026-03-01', 100);
        $this->seedCdpHeader(['consvigencia' => 2, 'valor' => 0.3]);
        $this->seedCdpLine(['consvigencia' => 2, 'valor' => 0.1]);
        $this->seedCdpLine(['consvigencia' => 2, 'valor' => 0.2]);
        $this->seedRp(2, 2, '201', '2026-03-01', 0.3);

        $rows = (new BusquedaCdpQuery($this->db))->search(new BusquedaCdpFilters())['rows'];

        $this->assertSame([2 => false, 1 => true], [$rows[0]->number => $rows[0]->isSpent, $rows[1]->number => $rows[1]->isSpent]);
        $this->assertSame(0.0, $rows[0]->balance);
    }

    public function test_the_text_matches_number_and_requester_exactly_and_purpose_in_part_within_the_other_filters(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 1, 'solicita' => 'Gobierno', 'fecha' => '2026-05-01']);
        $this->seedCdpHeader(['consvigencia' => 2, 'solicita' => 'Secretaría de Gobierno', 'fecha' => '2026-05-01']);
        $this->seedCdpHeader(['consvigencia' => 3, 'objeto' => 'Apoyo al gobierno local', 'fecha' => '2026-05-01']);
        $this->seedCdpHeader(['consvigencia' => 3, 'objeto' => 'Apoyo al gobierno local', 'tipo_mov' => '402']);
        $this->seedCdpHeader(['consvigencia' => 4, 'objeto' => 'Gobierno', 'fecha' => '2025-05-01', 'vigencia' => 2025]);
        $this->seedCdpHeader(['consvigencia' => 5, 'objeto' => 'Gobierno', 'fecha' => '2026-05-01', 'estado' => 'N']);

        $query = new BusquedaCdpQuery($this->db);
        $numbers = fn (array $input): array => array_map(
            fn (CdpEncontrado $row): int => $row->number,
            $query->search(BusquedaCdpFilters::fromInput($input))['rows'],
        );

        $this->assertSame([5, 4, 3, 1], $numbers(['text' => 'gobierno']));
        $this->assertSame([3, 1], $numbers(['text' => 'gobierno', 'date_from' => '2026-01-01', 'date_to' => '2026-12-31', 'status' => 'S']));
        $this->assertSame([3], $numbers(['text' => '3']));
    }

    public function test_the_number_filter_matches_any_part_and_the_total_counts_every_filter(): void
    {
        $this->cdpDatabase();
        foreach ([4, 14, 40, 41, 7] as $number) {
            $this->seedCdpHeader(['consvigencia' => $number, 'estado' => $number === 41 ? 'C' : 'S']);
        }

        $result = (new BusquedaCdpQuery($this->db))->search(BusquedaCdpFilters::fromInput(['number' => '4', 'status' => 'S', 'per_page' => '2', 'page' => '2']));

        $this->assertSame(3, $result['total']);
        $this->assertSame([4], array_map(fn (CdpEncontrado $row): int => $row->number, $result['rows']));
    }

    public function test_only_an_active_cdp_with_its_whole_value_left_can_be_annulled(): void
    {
        $row = fn (string $status, float $value, float $balance): CdpEncontrado => new CdpEncontrado('2026', 1, '01/01/2026', $value, $status, '', '', 0, $balance, false);

        $this->assertTrue($row('S', 100, 100)->canBeAnnulled());
        $this->assertFalse($row('S', 100, 99.99)->canBeAnnulled());
        $this->assertFalse($row('C', 100, 100)->canBeAnnulled());
        $this->assertFalse($row('S', 0, 0)->canBeAnnulled());
    }
}
