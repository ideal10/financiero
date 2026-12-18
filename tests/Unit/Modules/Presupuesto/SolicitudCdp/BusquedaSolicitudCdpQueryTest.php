<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\BusquedaSolicitudCdpFilters;
use Modules\Presupuesto\SolicitudCdp\BusquedaSolicitudCdpQuery;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpEncontrada;
use PHPUnit\Framework\TestCase;

final class BusquedaSolicitudCdpQueryTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
        $this->seedRequest(['consecutivo' => 1, 'fecha_solicitud' => '2026-02-01', 'objeto' => 'Papelería oficina', 'estado' => 'A']);
        $this->seedRequestLine(['valor' => 100]);
        $this->seedRequestLine(['valor' => 50.5]);
        $this->seed('ccpet_solicitud_cdp', ['id_solicitud_cdp' => 1, 'vigencia' => '2026', 'consecutivo' => 1]);
        $this->seedCdpHeader(['consvigencia' => 1]);
        $this->seedRequest(['id' => 2, 'consecutivo' => 2, 'fecha_solicitud' => '2026-03-01', 'objeto' => 'Aseo']);
        $this->seedRequest(['id' => 3, 'consecutivo' => 3, 'fecha_solicitud' => '2026-04-01', 'id_area_solicitante' => 99]);
        $this->seedRequest(['id' => 4, 'vigencia' => '2025', 'consecutivo' => 9]);
    }

    public function test_it_lists_the_fiscal_year_newest_first_with_the_value_and_cdp_leaving_out_requests_without_area(): void
    {
        $search = $this->query()->search(new BusquedaSolicitudCdpFilters('2026'));

        $this->assertSame(2, $search['total']);
        $this->assertSame([[2, 0.0, null, 'S'], [1, 150.5, 1, 'A']], array_map(
            fn (SolicitudCdpEncontrada $row): array => [$row->number, $row->value, $row->cdp, $row->status],
            $search['rows'],
        ));
        $this->assertSame(['01/02/2026', 'SECRETARIA DE GOBIERNO'], [$search['rows'][1]->requestDate, $search['rows'][1]->areaName]);
    }

    public function test_the_text_matches_part_of_the_purpose_the_number_the_whole_one_and_the_dates_apply(): void
    {
        $this->assertSame([1], $this->numbers(new BusquedaSolicitudCdpFilters('2026', text: 'oficina')));
        $this->assertSame([], $this->numbers(new BusquedaSolicitudCdpFilters('2026', number: '22')));
        $this->assertSame([2], $this->numbers(new BusquedaSolicitudCdpFilters('2026', dateFrom: '2026-02-15', dateTo: '2026-03-15')));
        $this->assertSame([2], $this->numbers(BusquedaSolicitudCdpFilters::fromInput('2026', ['status' => 'S', 'per_page' => '1'])));
    }

    public function test_an_annulled_cdp_is_not_shown_as_the_request_cdp(): void
    {
        $this->db->table('ccpetcdp')->update(['estado' => 'N']);

        $this->assertNull($this->query()->search(new BusquedaSolicitudCdpFilters('2026', number: '1'))['rows'][0]->cdp);
    }

    /**
     * @return list<int>
     */
    private function numbers(BusquedaSolicitudCdpFilters $filters): array
    {
        return array_map(fn (SolicitudCdpEncontrada $row): int => $row->number, $this->query()->search($filters)['rows']);
    }

    private function query(): BusquedaSolicitudCdpQuery
    {
        return new BusquedaSolicitudCdpQuery($this->db);
    }
}
