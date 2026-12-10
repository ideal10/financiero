<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting;

use App\Accounting\CostCenterRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class CostCenterRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_finds_only_active_cost_centers(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(10), nombre VARCHAR(100), estado CHAR(1))');
        $con->query("INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACIÓN ', 'S'), ('02', 'OBRAS', 'N')");

        $repository = new CostCenterRepository($con);

        $this->assertSame('ADMINISTRACIÓN', $repository->activeName('01'));
        $this->assertNull($repository->activeName('02'));
        $this->assertNull($repository->activeName('99'));
    }
}
