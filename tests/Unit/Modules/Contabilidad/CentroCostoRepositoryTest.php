<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Modules\Contabilidad\CentroCostoRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class CentroCostoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_finds_only_active_cost_centers(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(10), nombre VARCHAR(100), estado CHAR(1))');
        $con->query("INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACIÓN ', 'S'), ('02', 'OBRAS', 'N')");

        $repository = new CentroCostoRepository($this->throwawayConnection());

        $this->assertSame('ADMINISTRACIÓN', $repository->activeName('01'));
        $this->assertNull($repository->activeName('02'));
        $this->assertNull($repository->activeName('99'));
    }

    public function test_it_lists_the_active_cost_centers_and_optionally_only_the_entitys_own(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(10), nombre VARCHAR(100), estado CHAR(1), entidad CHAR(1))');
        $con->query("INSERT INTO centrocosto VALUES ('05', 'CONCEJO', 'S', 'N'), ('01', 'CENTRAL ', 'S', 'S'), ('02', 'OBRAS', 'N', 'S')");

        $repository = new CentroCostoRepository($this->throwawayConnection());

        $this->assertSame([['code' => '01', 'name' => 'CENTRAL'], ['code' => '05', 'name' => 'CONCEJO']], $repository->active());
        $this->assertSame([['code' => '01', 'name' => 'CENTRAL']], $repository->active(ownEntityOnly: true));
    }
}
