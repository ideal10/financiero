<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Organizacion;

use Modules\Mipg\Organizacion\OrganizacionRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Mipg\ParametroTables;

final class OrganizacionRepositoryTest extends TestCase
{
    use ParametroTables;

    public function test_every_dependency_is_listed_with_its_status(): void
    {
        $this->parameterDatabase()->query("UPDATE planacareas SET estado = 'N' WHERE codarea = 2");

        $this->assertSame(
            [['code' => 1, 'name' => 'DESPACHO', 'is_active' => true], ['code' => 2, 'name' => 'HACIENDA', 'is_active' => false]],
            (new OrganizacionRepository($this->throwawayConnection()))->dependencies(),
        );
    }

    public function test_only_active_positions_of_active_people_are_listed_once_each(): void
    {
        $con = $this->parameterDatabase();
        $con->query("INSERT INTO planestructura_terceros VALUES (2, '2', '100', 'S'), (3, '2', '200', 'N'), (4, '2', '300', 'S')");
        $con->query("UPDATE terceros SET estado = 'N' WHERE cedulanit = '300'");

        $this->assertSame(
            [
                ['identification_number' => '100', 'name' => 'ANA PEREZ', 'position' => 'Alcalde', 'dependency_code' => 1],
                ['identification_number' => '100', 'name' => 'ANA PEREZ', 'position' => 'Tesorero', 'dependency_code' => 2],
            ],
            (new OrganizacionRepository($this->throwawayConnection()))->employees(),
        );
    }
}
