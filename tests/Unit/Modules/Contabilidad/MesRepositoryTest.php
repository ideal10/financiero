<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Modules\Contabilidad\MesRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class MesRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_lists_the_active_months(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE meses (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50) NOT NULL, tipo VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query("INSERT INTO meses VALUES (1, 'ENERO', 'M', 'S'), (2, 'FEBRERO ', 'M', 'S'), (3, 'MARZO', 'M', 'N')");

        $this->assertSame([['number' => 1, 'name' => 'ENERO'], ['number' => 2, 'name' => 'FEBRERO']], (new MesRepository($this->throwawayConnection()))->active());
    }
}
