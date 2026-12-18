<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\SolicitudCdpCatalog;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpQuery;
use PHPUnit\Framework\TestCase;

final class SolicitudCdpQueryTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
    }

    public function test_it_reads_the_request_with_its_names_lines_future_years_and_the_neighbour_numbers_of_its_year(): void
    {
        $this->seedRequest(['consecutivo' => 5, 'tipo_contrato_o_acto' => 2, 'numero_acto' => 45, 'fecha_acto' => '2026-11-30', 'numero_vigencia_futura' => '7']);
        $this->seedRequestLine(['valor' => 600]);
        $this->seedRequestLine(['cuenta' => self::OPERATING_ACCOUNT, 'indicador' => '', 'cpc' => '', 'valor' => 100.25]);
        $this->seed('plan_solicitud_cdp_vigencias_futuras', ['solicitud_id' => 1, 'vigencia' => '2027', 'sector' => '33', 'proyecto' => 'P', 'fuente' => 'F', 'valor' => 80]);
        $this->seedRequest(['id' => 2, 'consecutivo' => 3]);
        $this->seedRequest(['id' => 3, 'consecutivo' => 8]);
        $this->seedRequest(['id' => 4, 'vigencia' => '2025', 'consecutivo' => 6]);

        $query = new SolicitudCdpQuery($this->db, new SolicitudCdpCatalog($this->db));
        $request = $query->find((int) $query->idOf('2026', 5));

        $this->assertSame([5, 'SECRETARIA DE GOBIERNO', 'CULTURA', 'NO APLICA', '45', '2026-11-30', 700.25, 3, 8], [
            $request['number'], $request['areaName'], $request['sectorName'], $request['procurement']['description'],
            $request['actNumber'], $request['actDate'], $request['total'], $request['previous'], $request['next'],
        ]);
        $this->assertSame([self::PROJECT, 'Promoción cultural', 'Eventos realizados', 'ADMINISTRACION CENTRAL', 'Vigencia actual', 'Artes escénicas'], [
            $request['lines'][0]['project'], $request['lines'][0]['names']['project'], $request['lines'][0]['names']['program'],
            $request['lines'][0]['names']['budgetSection'], $request['lines'][0]['names']['expenseValidity'], $request['lines'][0]['names']['cpc'],
        ]);
        $this->assertSame(['Papelería', ''], [$request['lines'][1]['names']['account'], $request['lines'][1]['project']]);
        $this->assertSame(['7', 80.0], [$request['futureYears']['agreementNumber'], $request['futureYears']['total']]);
        $this->assertNull($request['cdp']);
        $this->assertNull($query->idOf('2026', 6));
    }
}
