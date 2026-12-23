<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\SolicitudProyecto;

use App\Pdf\Signatory;
use Modules\Planeacion\SolicitudProyecto\FirmanteSolicitud;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

final class FirmanteSolicitudTest extends TestCase
{
    use PlaneacionTables;

    public function test_firma_el_titular_activo_del_cargo_del_area(): void
    {
        $this->db->table('planaccargos')->insert([
            ['codpadre' => 9, 'nombrecargo' => 'Auxiliar', 'dependencia' => 5, 'estado' => 'S'],
            ['codpadre' => 1, 'nombrecargo' => 'Secretaria de desarrollo', 'dependencia' => 5, 'estado' => 'S'],
        ]);
        $this->db->table('planestructura_terceros')->insert([
            ['codcargo' => '2', 'cedulanit' => '10', 'estado' => 'N'],
            ['codcargo' => '2', 'cedulanit' => '20', 'estado' => 'S'],
        ]);
        $this->db->table('terceros')->insert(['cedulanit' => '20', 'nombre1' => 'Gladys', 'nombre2' => '', 'apellido1' => 'Muñoz', 'apellido2' => 'Ruiz']);

        $this->assertEquals([new Signatory('GLADYS MUÑOZ RUIZ', 'SECRETARIA DE DESARROLLO')], (new FirmanteSolicitud($this->db))->delArea(5));
    }

    public function test_sin_titular_sale_el_cargo_y_sin_cargo_se_firma_a_mano(): void
    {
        $this->db->table('planaccargos')->insert(['codpadre' => 1, 'nombrecargo' => 'Tesorero', 'dependencia' => 2, 'estado' => 'S']);

        $this->assertEquals([new Signatory('', 'TESORERO')], (new FirmanteSolicitud($this->db))->delArea(2));
        $this->assertSame([], (new FirmanteSolicitud($this->db))->delArea(5));
    }
}
