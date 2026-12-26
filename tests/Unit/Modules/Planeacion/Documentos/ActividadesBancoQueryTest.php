<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Documentos;

use Modules\Planeacion\Documentos\ActividadesBancoQuery;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

final class ActividadesBancoQueryTest extends TestCase
{
    use PlaneacionTables;

    public function test_it_reads_only_the_activities_of_the_project_in_order(): void
    {
        $this->db->table('plan_banco_proyectos_det_actividades')->insert([
            ['banco_proyecto_id' => 1, 'indicador' => '240900100', 'descripcion' => 'Señalizar '],
            ['banco_proyecto_id' => 2, 'indicador' => '240900100', 'descripcion' => 'De otro proyecto'],
            ['banco_proyecto_id' => 1, 'indicador' => '240900200', 'descripcion' => 'Capacitar'],
            ['banco_proyecto_id' => 1, 'indicador' => '240900100', 'descripcion' => 'Demarcar'],
        ]);

        $this->assertSame([
            ['indicador' => '240900100', 'descripcion' => 'Señalizar'],
            ['indicador' => '240900200', 'descripcion' => 'Capacitar'],
            ['indicador' => '240900100', 'descripcion' => 'Demarcar'],
        ], (new ActividadesBancoQuery($this->db))->deProyecto(1));
    }

    public function test_a_project_without_activities_has_none(): void
    {
        $this->assertSame([], (new ActividadesBancoQuery($this->db))->deProyecto(9));
    }
}
