<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use PHPUnit\Framework\TestCase;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

/** Migration …000142: every line of a payroll egress fits in the detail, and it can run twice. */
final class DetalleParafiscalesMigrationTest extends TestCase
{
    use RunsMigration;
    use ThrowawayDatabase;

    public function test_it_keeps_the_lines_and_lets_an_egress_have_several(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE exogena_det_1001_2276 (id_exo INT NOT NULL, id_egre DOUBLE NOT NULL, tipoegreso VARCHAR(2) NOT NULL, valor DOUBLE NOT NULL, PRIMARY KEY (id_exo, id_egre, tipoegreso)) ENGINE=InnoDB');
        $con->query("INSERT INTO exogena_det_1001_2276 VALUES (1, 5, 'EN', 40)");

        $this->migrate($con, '2026_12_28_000142_add_id_exogena_det_1001_2276');
        $this->migrate($con, '2026_12_28_000142_add_id_exogena_det_1001_2276');

        $con->query("INSERT INTO exogena_det_1001_2276 (id_exo, id_egre, tipoegreso, valor) VALUES (1, 5, 'EN', 12)");
        $this->assertSame([['1', '40'], ['2', '12']], $con->query('SELECT id, valor FROM exogena_det_1001_2276 ORDER BY id')->fetch_all());
    }
}
