<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Modules\Contabilidad\VigenciaDesbloqueadaRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class VigenciaDesbloqueadaRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_lists_the_unlocked_years_newest_first(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE admbloqueoanio (anio VARCHAR(10) NOT NULL PRIMARY KEY, bloqueado VARCHAR(2) NOT NULL)');
        $con->query("INSERT INTO admbloqueoanio VALUES ('2024', 'N'), ('2026', 'N'), ('2025', 'S')");

        $this->assertSame(['2026', '2024'], (new VigenciaDesbloqueadaRepository($this->throwawayConnection()))->unlocked());
    }
}
