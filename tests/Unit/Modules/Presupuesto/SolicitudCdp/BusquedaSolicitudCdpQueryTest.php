<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\BusquedaSolicitudCdpQuery;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpEncontrada;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpSearch;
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
        $search = $this->query()->search(new SolicitudCdpSearch('2026'));

        $this->assertSame(2, $search['total']);
        $this->assertSame([[2, 0.0, null, 'S'], [1, 150.5, 1, 'A']], array_map(
            fn (SolicitudCdpEncontrada $row): array => [$row->number, $row->value, $row->cdp, $row->status],
            $search['rows'],
        ));
        $this->assertSame(['01/02/2026', 'SECRETARIA DE GOBIERNO'], [$search['rows'][1]->requestDate, $search['rows'][1]->areaName]);
    }

    public function test_the_text_the_number_the_dates_and_the_status(): void
    {
        $this->assertSame([1], $this->numbers(new SolicitudCdpSearch('2026', text: 'oficina', dateFrom: '2026-02-15')), 'El texto busca en todas las fechas');
        $this->assertSame([1], $this->numbers(new SolicitudCdpSearch('2026', text: self::PROJECT)));
        $this->assertSame([], $this->numbers(new SolicitudCdpSearch('2026', number: 22)));
        $this->assertSame([1], $this->numbers(new SolicitudCdpSearch('2026', number: 1, status: 'S', text: 'nada')), 'El número deja de lado los demás filtros');
        $this->assertSame([2], $this->numbers(new SolicitudCdpSearch('2026', dateFrom: '2026-02-15', dateTo: '2026-03-15')));
        $this->assertSame([2], $this->numbers(SolicitudCdpSearch::fromInput('2026', ['estado' => 'S', 'por_pagina' => '1'])));
    }

    public function test_busca_por_cdp_certificado_valor_area_y_tipo_de_presupuesto(): void
    {
        $this->certificado(1);
        $this->certificadoPaa(1);
        $this->db->table('plan_solicitud_cdp')->where('id', 1)->update(['certificado_paa_id' => 1]);
        $this->db->table('plan_solicitud_cdp_det')->where('valor', 100)->update(['certificado_id' => 1]);
        $this->db->table('plan_solicitud_cdp')->where('id', 2)->update(['tipo_presupuesto' => 1]);

        $this->assertSame([1], $this->numbers(new SolicitudCdpSearch('2026', cdp: 1)));
        $this->assertSame([1], $this->numbers(new SolicitudCdpSearch('2026', certificate: 51, dateFrom: '2026-12-01')));
        $this->assertSame([], $this->numbers(new SolicitudCdpSearch('2026', certificate: 1)));
        $this->assertSame([1], $this->numbers(new SolicitudCdpSearch('2026', value: '150.50')));
        $this->assertSame([2, 1], $this->numbers(new SolicitudCdpSearch('2026', area: '4')));
        $this->assertSame([2], $this->numbers(new SolicitudCdpSearch('2026', budgetType: '1')));
        $this->assertSame([1], $this->numbers(SolicitudCdpSearch::fromInput('2026', ['certificado_paa' => '301', 'fecha_inicial' => '2026-12-01'])));
        $this->assertSame([], $this->numbers(new SolicitudCdpSearch('2026', procurementCertificate: 1)));
        $row = $this->query()->search(new SolicitudCdpSearch('2026', number: 1))['rows'][0];
        $this->assertSame(['51', 301], [$row->certificates, $row->procurementCertificate]);
    }

    public function test_cuenta_cuantas_hay_en_cada_estado_sin_mirar_el_estado_elegido(): void
    {
        $this->assertSame(
            ['S' => ['count' => 1, 'amount' => 0.0], 'A' => ['count' => 1, 'amount' => 150.5], 'N' => ['count' => 0, 'amount' => 0.0]],
            $this->query()->statusTotals(new SolicitudCdpSearch('2026', status: 'S')),
        );
    }

    public function test_dice_los_filtros_en_palabras(): void
    {
        $filtros = ['estado' => 'S', 'tipo' => '2', 'fecha_inicial' => '2026-03-01', 'valor' => '1,000'];
        $this->assertSame('Vigencia: 2026   ·   Valor: 1,000.00   ·   Estado: Pendiente de CDP   ·   Tipo de presupuesto: Inversión   ·   Desde 01/03/2026', SolicitudCdpSearch::fromInput('2026', $filtros)->label());
        $this->assertSame('Vigencia: 2026   ·   Solicitud: 5', SolicitudCdpSearch::fromInput('2026', ['numero' => '5'] + $filtros)->label());
    }

    public function test_an_annulled_cdp_is_not_shown_as_the_request_cdp(): void
    {
        $this->db->table('ccpetcdp')->update(['estado' => 'N']);

        $this->assertNull($this->query()->search(new SolicitudCdpSearch('2026', number: 1))['rows'][0]->cdp);
    }

    /**
     * @return list<int>
     */
    private function numbers(SolicitudCdpSearch $filters): array
    {
        return array_map(fn (SolicitudCdpEncontrada $row): int => $row->number, $this->query()->search($filters)['rows']);
    }

    private function query(): BusquedaSolicitudCdpQuery
    {
        return new BusquedaSolicitudCdpQuery($this->db);
    }
}
