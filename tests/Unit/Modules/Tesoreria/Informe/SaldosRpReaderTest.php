<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Informe;

use Modules\Presupuesto\SaldosRp\FiltrosSaldosRp;
use Modules\Presupuesto\SaldosRp\SaldosRpQuery;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\Lector\SaldosRpReader;
use Modules\Tesoreria\Informe\TablaInforme;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpDatabase;

/**
 * Los saldos salen de la consulta de Presupuesto, que tiene sus propias pruebas
 * (SaldosRpQueryTest): aquí, que sean los mismos, uno por RP.
 */
final class SaldosRpReaderTest extends TestCase
{
    use ConsolidadoRpDatabase;

    public function test_the_same_balances_of_the_budget_report(): void
    {
        $this->consolidadoDatabase();
        foreach ([
            "ALTER TABLE ccpetrp ADD COLUMN estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            'ALTER TABLE cuentasccpet ADD COLUMN version INT NOT NULL DEFAULT 7',
            'CREATE TABLE ccpet_fuentes (id_fuente VARCHAR(11), fuente_financiacion VARCHAR(140))',
            'CREATE TABLE hum_nom_cdp_rp (nomina INT, rp INT, vigencia VARCHAR(4))',
            'CREATE TABLE humnom_presupuestal (id_nom INT, estado VARCHAR(1))',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $budget = (new SaldosRpQuery($this->db))->reporte(new FiltrosSaldosRp('2025-01-01', '2025-12-31', acumulado: true))->filas;
        $this->assertNotSame([], $budget);
        $read = fn (string $person = ''): TablaInforme => (new SaldosRpReader(new FuentesInforme($this->db, $this->con)))->read(new ConsultaInforme('2025-01-01', '2025-12-31', thirdParty: $person))[0];

        $table = $read();
        $this->assertSame(count($budget), $table->count());
        $this->assertEquals(array_sum(array_map(static fn ($row): float => $row->saldo(), $budget)), $table->totals[2]);
        $this->assertSame("/presupuesto/procesos/registro-presupuestal/ver/{$budget[0]->rp}?vigencia={$budget[0]->vigencia}", $table->groups[0]['rows'][0]['path']);
        $this->assertSame(0, $read('no existe')->count());
    }
}
