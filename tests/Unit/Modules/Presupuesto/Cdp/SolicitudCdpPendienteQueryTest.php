<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\LineaSolicitudCdp;
use Modules\Presupuesto\Cdp\SolicitudCdpPendiente;
use Modules\Presupuesto\Cdp\SolicitudCdpPendienteQuery;
use PHPUnit\Framework\TestCase;

final class SolicitudCdpPendienteQueryTest extends TestCase
{
    use CdpBasicoDatabase;
    use SolicitudCdpSeeds;

    public function test_it_lists_the_pending_requests_of_every_year_newest_number_first(): void
    {
        $this->requestDatabase();
        $this->seedRequest(['id' => 1, 'consecutivo' => 7, 'vigencia' => '2025']);
        $this->seedRequest(['id' => 2, 'consecutivo' => 9]);
        $this->seedRequest(['id' => 3, 'consecutivo' => 8, 'estado' => 'A']);
        $this->seedRequest(['id' => 4, 'consecutivo' => 10, 'estado' => 'N']);

        $numbers = array_map(static fn (SolicitudCdpPendiente $request): int => $request->number, $this->query()->pending());

        $this->assertSame([9, 7], $numbers);
    }

    public function test_the_area_name_comes_from_the_active_areas_only(): void
    {
        $this->requestDatabase();
        $this->seed('planacareas', ['codarea' => 5, 'nombrearea' => 'ARCHIVO', 'codpadrearea' => 0, 'estado' => 'N']);
        $this->seedRequest(['id' => 1, 'id_area_solicitante' => 4]);
        $this->seedRequest(['id' => 2, 'consecutivo' => 2, 'id_area_solicitante' => 5]);

        $requests = $this->query()->pending();

        $this->assertSame(['SECRETARIA DE GOBIERNO', ''], [$requests[0]->areaName, $requests[1]->areaName]);
        $this->assertSame('5', $requests[1]->areaCode);
    }

    public function test_the_lines_keep_their_stored_order_with_the_project_code(): void
    {
        $this->requestDatabase();
        $this->seedRequestLine(['id' => 2, 'valor' => 200]);
        $this->seedRequestLine(['id' => 1, 'valor' => 100, 'tipo_presupuesto' => 1, 'cuenta' => self::OPERATING_ACCOUNT, 'id_bpin' => 0, 'indicador' => '']);

        $lines = $this->query()->lines(1);

        $this->assertSame([100.0, 200.0], array_map(static fn (LineaSolicitudCdp $line): float => $line->value, $lines));
        $this->assertSame(['', self::PROJECT], [$lines[0]->project, $lines[1]->project]);
    }

    public function test_the_expense_type_comes_from_the_account_not_the_request_budget_type(): void
    {
        $this->requestDatabase();
        $this->seedRequestLine(['tipo_presupuesto' => 2]);
        $this->seedRequestLine(['tipo_presupuesto' => 4, 'cuenta' => '2.2.1.01', 'id_bpin' => 0, 'indicador' => '']);
        $this->seedRequestLine(['tipo_presupuesto' => 3, 'cuenta' => self::OPERATING_ACCOUNT, 'id_bpin' => 0, 'indicador' => '']);

        $lines = $this->query()->lines(1);

        $this->assertSame(
            [['3', 'Inversion'], ['2', 'Servicio de la deuda'], ['1', 'Funcionamiento']],
            array_map(static fn (LineaSolicitudCdp $line): array => [$line->expenseType, $line->expenseTypeName], $lines),
        );
    }

    public function test_a_line_carries_its_sectoral_detail_goal_and_the_names_the_screen_shows(): void
    {
        $this->requestDatabase();
        $this->seedRequestLine(['id_detalle_sectorial' => '19.01.17', 'meta' => 'Meta 4']);

        $line = $this->query()->lines(1)[0];

        $this->assertSame(['19.01.17', 'Meta 4'], [$line->sectoralDetail, $line->goal]);
        $this->assertSame([
            'budgetSection' => 'ADMINISTRACION CENTRAL',
            'expenseValidity' => '1 - Vigencia actual',
            'account' => 'Servicios para la comunidad',
            'source' => 'Libre destinación',
            'cpc' => 'Artes escénicas',
            'project' => 'Promoción cultural',
            'program' => 'Eventos realizados',
            'sector' => '33 - CULTURA',
            'plan' => '3301 - Promoción y acceso',
            'subprogram' => '1603 - Arte y cultura',
            'product' => '3301053 - Servicio de promoción',
        ], $line->names);
    }

    private function query(): SolicitudCdpPendienteQuery
    {
        return new SolicitudCdpPendienteQuery($this->db, new CdpBasicoCatalog($this->db));
    }
}
