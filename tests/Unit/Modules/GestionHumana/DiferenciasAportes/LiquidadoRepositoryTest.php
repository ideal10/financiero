<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\DiferenciasAportes;

use Modules\GestionHumana\DiferenciasAportes\Aporte;
use Modules\GestionHumana\DiferenciasAportes\LiquidadoRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class LiquidadoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_lee_los_pagos_activos_del_mes_con_su_planilla(): void
    {
        $repositorio = $this->repositorio();

        $this->assertSame([2026 => [4, 5], 2025 => [12]], $repositorio->periodos());
        $this->assertSame([1 => ['novedad' => 11, 'planilla' => 9], 2 => ['novedad' => 12, 'planilla' => 0]], $repositorio->delMes(2026, 4));
    }

    public function test_suma_lo_guardado_por_empleado_con_su_nombre(): void
    {
        $repositorio = $this->repositorio();

        $this->assertSame(['d10' => ['valor_salud_empleado' => 300.0, 'valor_fondo' => 7.0]], $repositorio->sumas([1, 2], [Aporte::SaludEmpleado, Aporte::Fondo]));
        $this->assertSame(['d10' => ['valor_arl' => 40.0]], $repositorio->sumas([9], [Aporte::Arl]));
        $this->assertSame(['d10' => 'ANA RUIZ'], $repositorio->nombres(['d10', 'd99']));
    }

    private function repositorio(): LiquidadoRepository
    {
        $con = $this->throwawayDatabase();
        $con->multi_query("CREATE TABLE humnomina (id_nom INT, mes TINYINT, vigencia VARCHAR(4), estado VARCHAR(1), novedad_id INT, retroactivo TINYINT, tipo TINYINT);
            CREATE TABLE humnomina_planilla_det (id_planilla INT, id_nom INT, estado VARCHAR(1));
            CREATE TABLE humnomina_det (id_nom INT, cedulanit VARCHAR(30), salud DOUBLE, fondosolid DOUBLE, arp DOUBLE);
            CREATE TABLE terceros (cedulanit VARCHAR(30), persona INT, nombre1 VARCHAR(30), nombre2 VARCHAR(30), apellido1 VARCHAR(30), apellido2 VARCHAR(30), razonsocial VARCHAR(30));
            INSERT INTO humnomina VALUES (1,4,'2026','P',11,0,1), (2,4,'2026','S',12,0,1), (3,4,'2026','N',13,0,1), (4,4,'2026','P',14,1,1), (5,5,'2026','P',15,0,1), (6,12,'2025','P',16,0,1), (8,4,'2026','N',0,0,2), (9,4,'2026','P',0,0,2);
            INSERT INTO humnomina_planilla_det VALUES (9,1,'S'), (8,2,'N');
            INSERT INTO humnomina_det VALUES (1,'10',100,7,0), (2,'10',200,0,0), (9,'10',0,0,40);
            INSERT INTO terceros VALUES ('10',2,'ANA','','RUIZ','','');");
        while ($con->more_results()) {
            $con->next_result();
        }

        return new LiquidadoRepository($this->throwawayConnection());
    }
}
