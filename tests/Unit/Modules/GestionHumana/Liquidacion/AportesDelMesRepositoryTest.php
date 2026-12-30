<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Liquidacion;

use Modules\GestionHumana\Liquidacion\AportesDelMes;
use Modules\GestionHumana\Liquidacion\AportesDelMesRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class AportesDelMesRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_suma_lo_que_cotizo_en_las_otras_liquidaciones_activas_del_mes(): void
    {
        $this->nominas();
        $repositorio = new AportesDelMesRepository($this->throwawayConnection());

        $this->assertEquals([
            'd10' => new AportesDelMes(base: 6_000_000, baseVacaciones: 1_000_000, fondo: 60_000),
            'd20' => new AportesDelMes(base: 3_000_000),
        ], $repositorio->otras(2026, 5, [99]));
    }

    public function test_no_cuenta_la_que_se_calcula_ni_las_de_la_planilla(): void
    {
        $this->nominas();
        $repositorio = new AportesDelMesRepository($this->throwawayConnection());

        $this->assertEquals(['d10' => new AportesDelMes(base: 1_000_000, fondo: 10_000)], $repositorio->otras(2026, 5, [1]));
        $this->assertSame([], $repositorio->otras(2026, 5, [], [1, 2]));
    }

    /** Un segundo retroactivo cuenta el primero; la original de un retroactivo cuenta siempre. */
    public function test_cuenta_los_retroactivos_de_la_misma_preliquidacion(): void
    {
        $this->nominas();
        $this->throwawayConnection()->unprepared("INSERT INTO humnomina (id_nom, mes, vigencia, estado, novedad_id, retroactivo) VALUES (7,5,'2026','S',1,1);
            INSERT INTO humnomina_det VALUES (7,'10','45','AJUSTE',300000,12000,3000)");
        $repositorio = new AportesDelMesRepository($this->throwawayConnection());

        $this->assertEquals(6_300_000, $repositorio->otras(2026, 5, [])['d10']->base);
        $this->assertEquals(1_300_000, $repositorio->otras(2026, 5, [1])['d10']->base);
    }

    private function nominas(): void
    {
        $con = $this->throwawayDatabase();
        $con->multi_query("CREATE TABLE humnomina (id_nom INT PRIMARY KEY, mes TINYINT, vigencia VARCHAR(4), estado VARCHAR(1), novedad_id INT, retroactivo TINYINT DEFAULT 0, tipo TINYINT DEFAULT 1);
            CREATE TABLE humnomina_det (id_nom INT, cedulanit VARCHAR(30), tipopago VARCHAR(2), detalle VARCHAR(100), ibc DOUBLE, pension DOUBLE, fondosolid DOUBLE);
            CREATE TABLE hum_vacaciones (num_vaca INT, estado VARCHAR(2), paga_ibc VARCHAR(2));
            CREATE TABLE hum_vacaciones_det (num_vaca INT, doc_funcionario VARCHAR(30), vigencia VARCHAR(4), mes VARCHAR(2));
            INSERT INTO humnomina (id_nom, mes, vigencia, estado, novedad_id, tipo) VALUES (1,5,'2026','P',1,1), (2,5,'2026','S',2,1), (3,5,'2026','N',3,1), (4,4,'2026','P',4,1), (5,5,'2025','P',5,1), (6,5,'2026','P',0,2);
            INSERT INTO humnomina_det VALUES (1,'10','01','SUELDO PERSONAL DE NOMINA',4000000,160000,50000), (1,'10','05','AUXILIO DE TRANSPORTE',249095,0,0),
                (1,'10','01','VACACIONES - SUELDO PERSONAL DE NOMINA',1000000,0,7000), (1,'20','01','SUELDO PERSONAL DE NOMINA',3000000,120000,0), (1,'20','01','VACACIONES - SUELDO PERSONAL DE NOMINA',500000,0,0),
                (2,'10','07','BONIFICACION',1000000,40000,10000), (2,'10','40','VACACIONES',2000000,80000,20000),
                (3,'10','01','SUELDO',9,9,9), (4,'10','01','SUELDO',9,9,9), (5,'10','01','SUELDO',9,9,9), (6,'10','01','SUELDO',9,9,9);
            INSERT INTO hum_vacaciones VALUES (1,'S','S'), (2,'S','N');
            INSERT INTO hum_vacaciones_det VALUES (1,'10','2026','5'), (2,'20','2026','5');");
        while ($con->more_results()) {
            $con->next_result();
        }
    }
}
