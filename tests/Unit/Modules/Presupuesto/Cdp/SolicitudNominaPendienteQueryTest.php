<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\SolicitudNominaPendienteQuery;
use PHPUnit\Framework\TestCase;

final class SolicitudNominaPendienteQueryTest extends TestCase
{
    use CdpBasicoDatabase;
    use NominaCdpSeeds;

    public function test_it_lists_the_requests_waiting_for_their_cdp_newest_first(): void
    {
        $this->payrollDatabase();
        $this->seedPayrollRequest(['id' => 5, 'consecutivo' => 90, 'vigencia' => '2025', 'id_nom' => 600]);
        $this->seedPayrollRequest();
        $this->seedPayrollRequest(['id' => 8, 'consecutivo' => 104, 'id_nom' => 669, 'estado' => 'N']);
        $this->seedPayrollRequest(['id' => 9, 'consecutivo' => 105, 'id_nom' => 670], payrollState: 'N');
        $this->seedPayrollRequest(['id' => 10, 'consecutivo' => 106, 'id_nom' => 671]);
        $this->db->table('hum_nom_cdp_rp')->where('solicitud', 106)->update(['cdp' => 50]);

        $query = new SolicitudNominaPendienteQuery($this->db);

        $this->assertSame([103, 90], array_column($query->pending(), 'number'));
        $this->assertSame([7, 103, '2026', '2026-12-07', 668, 'Nómina de diciembre', 1000.0], array_values($query->find(7)->toArray()));
        $this->assertNull($query->find(8));
        $this->assertNull($query->find(9));
        $this->assertNull($query->find(10));
    }

    public function test_the_first_date_is_the_request_or_the_latest_cdp_when_dates_are_restricted(): void
    {
        $this->payrollDatabase();
        $this->seedPayrollRequest();
        $this->seedCdpHeader(['consvigencia' => 1, 'fecha' => '2026-12-10', 'estado' => 'C']);
        $this->seedCdpHeader(['consvigencia' => 2, 'fecha' => '2026-12-20', 'estado' => 'N']);
        $query = new SolicitudNominaPendienteQuery($this->db);
        $request = $query->find(7);

        $this->assertSame('2026-12-10', $query->minimumDate($request));
        $this->db->table('configbasica')->update(['restriccion_fechas' => 'N']);
        $this->assertSame('2026-12-07', $query->minimumDate($request));
    }
}
