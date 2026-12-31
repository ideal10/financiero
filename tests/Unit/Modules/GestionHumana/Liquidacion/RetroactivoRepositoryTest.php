<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Liquidacion;

use Modules\GestionHumana\Liquidacion\RetroactivoRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class RetroactivoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_suma_los_retroactivos_activos_de_esa_preliquidacion(): void
    {
        $repositorio = $this->repositorio();

        $this->assertEquals([
            5 => ['salarios' => [2_100_000.0, 2_200_000.0], 'pagos' => ['45' => 200_000.0, '51' => 49_095.0]],
            6 => ['salarios' => [3_000_000.0], 'pagos' => ['45' => 50_000.0]],
        ], $repositorio->pagados(1));
        $this->assertEquals([5 => ['salarios' => [2_100_000.0], 'pagos' => ['45' => 100_000.0, '51' => 49_095.0]]], $repositorio->pagados(1, 11));
        $this->assertSame([], $repositorio->pagados(2));
    }

    public function test_el_salario_de_un_retroactivo_guardado(): void
    {
        $this->assertSame([5 => [2_100_000.0]], $this->repositorio()->salarios(10));
    }

    public function test_avisa_los_escritos_a_mano_del_anio(): void
    {
        $repositorio = $this->repositorio();

        $this->assertSame(['La preliquidación 31 - RETROACTIVO ya tiene $947.815 de retroactivos para 2 de estos empleados.'], $repositorio->avisos(2026, ['45', '51'], [5, 6]));
        $this->assertSame([], $repositorio->avisos(2026, ['45', '51'], [7]));
    }

    private function repositorio(): RetroactivoRepository
    {
        $this->throwawayDatabase();
        $db = $this->throwawayConnection();
        $db->unprepared("CREATE TABLE humnomina (id_nom INT PRIMARY KEY, estado VARCHAR(1), novedad_id INT, retroactivo TINYINT, tipo TINYINT);
            CREATE TABLE humnomina_det (id_nom INT, idfuncionario INT, tipopago VARCHAR(4), salbas DOUBLE, devendias DOUBLE);
            CREATE TABLE hum_novedadespagos_cab (id INT, vigencia VARCHAR(4), estado VARCHAR(1), descripcion VARCHAR(50));
            CREATE TABLE hum_novedadespagos (codigo INT, idfun INT, tipo VARCHAR(4), valord DOUBLE);
            INSERT INTO humnomina VALUES (9,'P',1,0,1), (10,'P',1,1,1), (11,'S',1,1,1), (12,'N',1,1,1);
            INSERT INTO humnomina_det VALUES (9,5,'01',2000000,2000000), (10,5,'45',2100000,100000), (10,5,'51',2100000,49095), (11,5,'45',2200000,100000), (11,6,'45',3000000,50000), (12,5,'45',9000000,9);
            INSERT INTO hum_novedadespagos_cab VALUES (30,'2025','S','VIEJA'), (31,'2026','S','RETROACTIVO'), (32,'2026','N','ANULADA');
            INSERT INTO hum_novedadespagos VALUES (30,5,'45',9), (31,5,'45',400530), (31,5,'51',147285), (31,6,'45',400000), (31,8,'45',5), (32,5,'45',9), (31,6,'01',7)");

        return new RetroactivoRepository($db);
    }
}
